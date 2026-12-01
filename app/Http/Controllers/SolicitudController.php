<?php

namespace App\Http\Controllers;

use App\Mail\SolicitudAprobada;
use App\Models\Academico\Curso;
use App\Models\ArchivoExcel;
use App\Models\Auditoria;
use App\Models\Estudiante\Acudiente;
use App\Models\Estudiante\CaracterizacionDiscapacidad;
use App\Models\Estudiante\Estudiante;
use App\Models\Solicitud;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class SolicitudController extends Controller
{
    public function index()
    {
        return view('solicitudes.index', [
            'solicitudes' => $this->solicitudesPorEstado(Solicitud::ESTADO_EN_ESPERA),
            'cursos' => $this->cursosDisponibles(),
        ]);
    }

    public function updateStatus(Request $request, Solicitud $solicitud)
    {
        $datos = $request->validate([
            'estado' => ['required', 'in:'.Solicitud::ESTADO_APROBADO.','.Solicitud::ESTADO_DENEGADO],
            'role' => ['nullable', Rule::in(['Estudiante'])],
            'id_curso' => [
                Rule::requiredIf(fn () => $request->input('estado') === Solicitud::ESTADO_APROBADO),
                'nullable',
                'integer',
                'exists:curso,id_curso',
            ],
        ]);
        $estado = $datos['estado'];
        $idCurso = $datos['id_curso'] ?? null;
        $rolCuenta = $estado === Solicitud::ESTADO_APROBADO
            ? ($datos['role'] ?? 'Estudiante')
            : null;

        $resultado = DB::transaction(function () use ($solicitud, $estado, $rolCuenta, $idCurso): array {
            $solicitud = Solicitud::query()
                ->lockForUpdate()
                ->findOrFail($solicitud->getKey());

            if ($solicitud->estado !== Solicitud::ESTADO_EN_ESPERA) {
                return ['atendida' => true];
            }

            if ($estado === Solicitud::ESTADO_DENEGADO) {
                $solicitud->update(['estado' => $estado]);
                Auditoria::registrar('denegar', 'solicitud', $solicitud->id_solicitud, []);

                return ['atendida' => false, 'denegada' => true];
            }

            $curso = Curso::query()->with('grado')->lockForUpdate()->findOrFail($idCurso);
            $correo = mb_strtolower(trim($solicitud->acudiente_correo));
            if (mb_strlen($correo) > 100) {
                throw ValidationException::withMessages([
                    'solicitud' => 'No se puede crear la cuenta: el correo supera el máximo permitido para iniciar sesión.',
                ]);
            }

            $documento = trim((string) $solicitud->estudiante_numero_documento);
            if ($documento === '') {
                throw ValidationException::withMessages([
                    'solicitud' => 'No se puede aprobar la solicitud porque falta el documento del estudiante.',
                ]);
            }

            $usuarioPorCorreo = User::query()
                ->whereRaw('LOWER(TRIM(email)) = ?', [$correo])
                ->first();
            $usuariosPorDocumento = $this->usuariosConDocumento($documento);

            if ($usuariosPorDocumento->count() > 1) {
                throw ValidationException::withMessages([
                    'solicitud' => 'No se puede aprobar la solicitud porque el documento está vinculado a más de una cuenta.',
                ]);
            }

            $usuarioPorDocumento = $usuariosPorDocumento->first();
            if ($usuarioPorCorreo && $usuarioPorDocumento
                && $usuarioPorCorreo->id_users !== $usuarioPorDocumento->id_users) {
                throw ValidationException::withMessages([
                    'solicitud' => 'No se puede aprobar la solicitud porque el correo y el documento ya pertenecen a cuentas distintas.',
                ]);
            }

            $usuario = $usuarioPorCorreo ?? $usuarioPorDocumento;

            if ($usuario && strtolower($usuario->effective_role) !== 'estudiante') {
                throw ValidationException::withMessages([
                    'solicitud' => 'No se puede aprobar la solicitud porque el correo ya pertenece a una cuenta con otro rol.',
                ]);
            }

            if ($usuario && in_array(mb_strtolower(trim($usuario->name)), ['andres', 'yoiner', 'yojhan'], true)) {
                throw ValidationException::withMessages([
                    'solicitud' => 'No se puede asociar la solicitud a una cuenta de prueba del equipo.',
                ]);
            }

            if ($usuario) {
                $documentoEnPerfil = trim((string) $usuario->estudiante()->value('documento_identidad'));
                $tieneOtraSolicitudAprobada = $usuario->solicitudes()
                    ->where('estado', Solicitud::ESTADO_APROBADO)
                    ->where('estudiante_numero_documento', '!=', $documento)
                    ->exists();

                if (($documentoEnPerfil !== '' && $documentoEnPerfil !== $documento) || $tieneOtraSolicitudAprobada) {
                    throw ValidationException::withMessages([
                        'solicitud' => 'No se puede aprobar la solicitud porque la cuenta ya está vinculada a otro documento de estudiante.',
                    ]);
                }
            }

            $contrasenaTemporal = null;
            $cuentaExistente = (bool) $usuario;

            if ($usuario) {
                $usuario->forceFill([
                    'email' => $correo,
                    'role' => $rolCuenta,
                    'status' => 'Activo',
                    'nom_rol' => $rolCuenta,
                    'estado' => 'Activo',
                ])->save();
            } else {
                $contrasenaTemporal = Str::random(20);
                $usuario = User::create([
                    'name' => $this->nombreUsuario($solicitud),
                    'email' => $correo,
                    'password' => Hash::make($contrasenaTemporal),
                    'role' => $rolCuenta,
                    'status' => 'Activo',
                    'nom_rol' => $rolCuenta,
                    'estado' => 'Activo',
                ]);
            }

            $this->crearOActualizarPerfilEstudiante($solicitud, $usuario, $curso);

            $solicitud->update([
                'estado' => Solicitud::ESTADO_APROBADO,
                'id_usuario' => $usuario->id_users,
            ]);

            return [
                'atendida' => false,
                'denegada' => false,
                'solicitud' => $solicitud,
                'usuario' => $usuario,
                'curso' => $curso,
                'contrasena_temporal' => $contrasenaTemporal,
                'cuenta_existente' => $cuentaExistente,
            ];
        });

        if ($resultado['atendida']) {
            return back()->with('warning', 'Esta solicitud ya había sido atendida.');
        }

        if ($resultado['denegada']) {
            return back()->with('success', 'La solicitud se marcó como denegada. No se creó ninguna cuenta.');
        }

        Auditoria::registrar('aprobar', 'solicitud', $resultado['solicitud']->id_solicitud, [
            'cuenta_existente' => $resultado['cuenta_existente'],
            'curso' => $resultado['curso']->nombre_curso,
        ]);

        if ($resultado['cuenta_existente']) {
            return back()->with('warning', 'La solicitud fue aprobada y la cuenta ya existía. No se cambió la contraseña; el usuario puede usar la recuperación de contraseña.');
        }

        try {
            Mail::to($resultado['solicitud']->acudiente_correo)->send(new SolicitudAprobada(
                $resultado['solicitud'],
                $resultado['usuario'],
                $resultado['contrasena_temporal'],
                $resultado['curso'],
            ));
        } catch (Throwable $exception) {
            report($exception);

            return back()->with('warning', 'La solicitud fue aprobada y la cuenta quedó activa, pero no se pudo enviar el correo. Revisa la configuración del correo y ayuda al usuario a restablecer su contraseña.');
        }

        return back()->with('success', "La solicitud fue aprobada, la cuenta quedó activa y el estudiante fue asignado a {$resultado['curso']->nombre_curso} ({$resultado['curso']->grado?->nombre_grado}). Se envió el correo de acceso.");
    }

    private function crearOActualizarPerfilEstudiante(Solicitud $solicitud, User $usuario, Curso $curso): void
    {
        $datos = [
            'estudiante_tipo_documento' => $solicitud->estudiante_tipo_documento,
            'estudiante_numero_documento' => $solicitud->estudiante_numero_documento,
            'estudiante_nombres' => $solicitud->estudiante_nombres,
            'estudiante_apellidos' => $solicitud->estudiante_apellidos,
            'estudiante_fecha_nacimiento' => $solicitud->estudiante_fecha_nacimiento,
            'estudiante_genero' => $solicitud->estudiante_genero,
            'estudiante_tipo_sangre' => $solicitud->estudiante_tipo_sangre,
            'estudiante_lugar_nacimiento' => $solicitud->estudiante_lugar_nacimiento,
            'estudiante_eps' => $solicitud->estudiante_eps,
            'acudiente_tipo_documento' => $solicitud->acudiente_tipo_documento,
            'acudiente_numero_documento' => $solicitud->acudiente_numero_documento,
            'acudiente_nombres' => $solicitud->acudiente_nombres,
            'acudiente_apellidos' => $solicitud->acudiente_apellidos,
            'acudiente_fecha_nacimiento' => $solicitud->acudiente_fecha_nacimiento,
            'acudiente_genero' => $solicitud->acudiente_genero,
            'acudiente_parentesco' => $solicitud->acudiente_parentesco,
            'acudiente_direccion' => $solicitud->acudiente_direccion,
            'acudiente_telefono' => $solicitud->acudiente_telefono,
            'acudiente_correo' => $solicitud->acudiente_correo,
            'acudiente_lugar_trabajo' => $solicitud->acudiente_lugar_trabajo,
            'acudiente_ocupacion' => $solicitud->acudiente_ocupacion,
        ];

        validator($datos, [
            'estudiante_tipo_documento' => ['required', Rule::in(['RC', 'TI', 'CC', 'CE', 'PASAPORTE', 'PPT'])],
            'estudiante_numero_documento' => ['required', 'string', 'max:20'],
            'estudiante_nombres' => ['required', 'string', 'max:50'],
            'estudiante_apellidos' => ['required', 'string', 'max:50'],
            'estudiante_fecha_nacimiento' => ['required', 'date'],
            'estudiante_genero' => ['required', Rule::in(['Masculino', 'Femenino', 'Otro'])],
            'estudiante_tipo_sangre' => ['required', Rule::in(['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'])],
            'estudiante_lugar_nacimiento' => ['nullable', 'string', 'max:80'],
            'estudiante_eps' => ['nullable', 'string', 'max:80'],
            'acudiente_tipo_documento' => ['required', Rule::in(['CC', 'TI', 'CE', 'PASAPORTE', 'PEP', 'PPT'])],
            'acudiente_numero_documento' => ['required', 'string', 'max:20'],
            'acudiente_nombres' => ['required', 'string', 'max:50'],
            'acudiente_apellidos' => ['required', 'string', 'max:50'],
            'acudiente_fecha_nacimiento' => ['nullable', 'date'],
            'acudiente_genero' => ['required', Rule::in(['Masculino', 'Femenino', 'Otro'])],
            'acudiente_parentesco' => ['required', 'string', 'max:30'],
            'acudiente_direccion' => ['nullable', 'string', 'max:150'],
            'acudiente_telefono' => ['nullable', 'string', 'max:20'],
            'acudiente_correo' => ['nullable', 'email', 'max:100'],
            'acudiente_lugar_trabajo' => ['nullable', 'string', 'max:100'],
            'acudiente_ocupacion' => ['nullable', 'string', 'max:60'],
        ], [
            'estudiante_nombres.max' => 'Los nombres del estudiante superan los 50 caracteres permitidos por su ficha. Corrige la solicitud antes de aprobarla.',
            'estudiante_apellidos.max' => 'Los apellidos del estudiante superan los 50 caracteres permitidos por su ficha. Corrige la solicitud antes de aprobarla.',
            'acudiente_nombres.max' => 'Los nombres del acudiente superan los 50 caracteres permitidos por su ficha. Corrige la solicitud antes de aprobarla.',
            'acudiente_apellidos.max' => 'Los apellidos del acudiente superan los 50 caracteres permitidos por su ficha. Corrige la solicitud antes de aprobarla.',
        ])->validate();

        $acudiente = Acudiente::query()->firstOrCreate(
            ['documento_identidad' => $solicitud->acudiente_numero_documento],
            [
                'tipo_documento' => $solicitud->acudiente_tipo_documento,
                'nombres_acudiente' => $solicitud->acudiente_nombres,
                'apellidos_acudiente' => $solicitud->acudiente_apellidos,
                'fecha_nacimiento' => $solicitud->acudiente_fecha_nacimiento,
                'genero' => $solicitud->acudiente_genero,
                'parentesco_estudiante' => $solicitud->acudiente_parentesco,
                'direccion_residencia' => $solicitud->acudiente_direccion,
                'telefono_acudiente' => $solicitud->acudiente_telefono,
                'correo_acudiente' => $solicitud->acudiente_correo,
                'lugar_trabajo' => $solicitud->acudiente_lugar_trabajo,
                'ocupacion' => $solicitud->acudiente_ocupacion,
            ],
        );

        $estudiante = Estudiante::query()
            ->where('documento_identidad', $solicitud->estudiante_numero_documento)
            ->orWhere('id_usuario', $usuario->id_users)
            ->lockForUpdate()
            ->first();

        if ($estudiante && (
            (int) $estudiante->id_usuario !== (int) $usuario->id_users
            || $estudiante->documento_identidad !== $solicitud->estudiante_numero_documento
        )) {
            throw ValidationException::withMessages([
                'solicitud' => 'No se puede aprobar: el documento del estudiante ya está vinculado a otra ficha o cuenta.',
            ]);
        }

        if ($estudiante) {
            $estudiante->update([
                'id_curso' => $curso->id_curso,
                'id_acudiente' => $acudiente->id_acudiente,
            ]);

            if (mb_strtolower(trim((string) $solicitud->estudiante_tiene_discapacidad)) === 'si') {
                $datosCaracterizacion = [
                    'tipo_discapacidad' => $solicitud->estudiante_tipo_discapacidad,
                    'diagnostico' => $solicitud->estudiante_diagnostico_discapacidad,
                    'grado_discapacidad' => $solicitud->estudiante_grado_discapacidad,
                    'permanencia' => $solicitud->estudiante_permanencia_discapacidad,
                    'grado_atencion' => $solicitud->estudiante_grado_atencion,
                ];
                validator($datosCaracterizacion, [
                    'tipo_discapacidad' => ['required', 'string', 'max:60'],
                    'diagnostico' => ['required', 'string', 'max:150'],
                    'grado_discapacidad' => ['required', Rule::in(['Leve', 'Moderada', 'Severa'])],
                    'permanencia' => ['required', Rule::in(['Temporal', 'Permanente'])],
                    'grado_atencion' => ['required', 'string', 'max:80'],
                ])->validate();

                if ($estudiante->id_caracterizacion) {
                    CaracterizacionDiscapacidad::whereKey($estudiante->id_caracterizacion)->update($datosCaracterizacion);
                } else {
                    $caracterizacion = CaracterizacionDiscapacidad::create($datosCaracterizacion);
                    $estudiante->update(['id_caracterizacion' => $caracterizacion->id_caracterizacion]);
                }
            }

            return;
        }

        $idCaracterizacion = null;
        if (mb_strtolower(trim((string) $solicitud->estudiante_tiene_discapacidad)) === 'si') {
            $datosCaracterizacion = [
                'tipo_discapacidad' => $solicitud->estudiante_tipo_discapacidad,
                'diagnostico' => $solicitud->estudiante_diagnostico_discapacidad,
                'grado_discapacidad' => $solicitud->estudiante_grado_discapacidad,
                'permanencia' => $solicitud->estudiante_permanencia_discapacidad,
                'grado_atencion' => $solicitud->estudiante_grado_atencion,
            ];
            validator($datosCaracterizacion, [
                'tipo_discapacidad' => ['required', 'string', 'max:60'],
                'diagnostico' => ['required', 'string', 'max:150'],
                'grado_discapacidad' => ['required', Rule::in(['Leve', 'Moderada', 'Severa'])],
                'permanencia' => ['required', Rule::in(['Temporal', 'Permanente'])],
                'grado_atencion' => ['required', 'string', 'max:80'],
            ])->validate();

            $idCaracterizacion = CaracterizacionDiscapacidad::query()
                ->create($datosCaracterizacion)
                ->id_caracterizacion;
        }

        Estudiante::query()->create([
            'id_usuario' => $usuario->id_users,
            'id_curso' => $curso->id_curso,
            'id_acudiente' => $acudiente->id_acudiente,
            'id_caracterizacion' => $idCaracterizacion,
            'tipo_documento' => $solicitud->estudiante_tipo_documento,
            'documento_identidad' => $solicitud->estudiante_numero_documento,
            'nombres_estudiante' => $solicitud->estudiante_nombres,
            'apellidos_estudiante' => $solicitud->estudiante_apellidos,
            'fecha_nacimiento' => $solicitud->estudiante_fecha_nacimiento,
            'genero' => $solicitud->estudiante_genero,
            'tipo_sangre' => $solicitud->estudiante_tipo_sangre,
            'lugar_nacimiento' => $solicitud->estudiante_lugar_nacimiento,
            'eps' => $solicitud->estudiante_eps,
            'estado_estudiante' => 'Activo',
        ]);
    }

    /**
     * @return Collection<int, Curso>
     */
    private function cursosDisponibles()
    {
        return Curso::query()->with('grado')->orderBy('nombre_curso')->get();
    }

    private function solicitudesPorEstado(string $estado)
    {
        return Solicitud::query()
            ->when($estado !== 'todos', fn ($query) => $query->where('estado', $estado))
            ->with('usuario.estudiante.curso.grado')
            ->latest('id_solicitud')
            ->paginate(15);
    }

    private function nombreUsuario(Solicitud $solicitud): string
    {
        $nombreCompleto = trim($solicitud->estudiante_nombres.' '.$solicitud->estudiante_apellidos);
        $nombre = mb_substr($nombreCompleto, 0, 30);

        if (! User::query()->where('name', $nombre)->exists()) {
            return $nombre;
        }

        $contador = 1;
        do {
            $sufijo = ' #'.$solicitud->id_solicitud.($contador > 1 ? '-'.$contador : '');
            $nombre = mb_substr($nombreCompleto, 0, 30 - mb_strlen($sufijo)).$sufijo;
            $contador++;
        } while (User::query()->where('name', $nombre)->exists());

        return $nombre;
    }

    private function usuariosConDocumento(string $documento): EloquentCollection
    {
        return User::query()
            ->where(function ($query) use ($documento): void {
                $query->whereHas('estudiante', fn ($query) => $query->where('documento_identidad', $documento))
                    ->orWhereHas('profesor', fn ($query) => $query->where('documento_profesor', $documento))
                    ->orWhereHas('solicitudes', fn ($query) => $query
                        ->where('estado', Solicitud::ESTADO_APROBADO)
                        ->where('estudiante_numero_documento', $documento));
            })
            ->limit(2)
            ->get();
    }

    public function exportStudents(?Request $request = null)
    {
        $estado = $request?->query('estado', 'todos') ?? 'todos';
        abort_unless(in_array($estado, ['todos', ...Solicitud::ESTADOS], true), 422);
        $isAdministrador = strtolower((string) auth()->user()?->effective_role) === 'administrador';

        $columns = ['id_solicitud', 'estudiante_tipo_documento', 'estudiante_numero_documento', 'estudiante_nombres', 'estudiante_apellidos', 'estudiante_fecha_nacimiento', 'estudiante_genero', 'estudiante_tipo_sangre', 'estudiante_lugar_nacimiento', 'estudiante_eps', 'estudiante_estado', 'estudiante_tiene_discapacidad'];
        if ($isAdministrador) {
            $columns = [...$columns, 'estudiante_tipo_discapacidad', 'estudiante_diagnostico_discapacidad', 'estudiante_grado_discapacidad', 'estudiante_permanencia_discapacidad', 'estudiante_grado_atencion'];
        }
        $columns = [...$columns, 'usuario', 'estado'];
        $disabilityColumns = ['estudiante_tipo_discapacidad', 'estudiante_diagnostico_discapacidad', 'estudiante_grado_discapacidad', 'estudiante_permanencia_discapacidad', 'estudiante_grado_atencion'];
        $labels = ['ID solicitud', 'Tipo documento', 'Documento', 'Nombres', 'Apellidos', 'Fecha nacimiento', 'Género', 'Sangre', 'Lugar nacimiento', 'EPS', 'Estado', 'Discapacidad'];
        if ($isAdministrador) {
            $labels = [...$labels, 'Tipo discapacidad', 'Diagnóstico', 'Grado', 'Permanencia', 'Atención'];
        }
        $labels[] = 'Usuario';
        $sanitize = function (string $value): string {
            if ($value !== '' && str_contains("=+-@\t\r", $value[0])) {
                return "'".$value;
            }

            return $value;
        };

        $labels[] = 'Estado solicitud';
        $filename = $estado === 'todos' ? 'todas-las-solicitudes.csv' : 'solicitudes-'.$estado.'.csv';
        Auditoria::registrar('exportar', 'solicitudes', null, ['estado' => $estado]);

        return response()->streamDownload(function () use ($columns, $disabilityColumns, $labels, $estado, $sanitize): void {
            $out = fopen('php://output', 'wb');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map($sanitize, $labels), ';');
            Solicitud::query()
                ->with('usuario')
                ->when($estado !== 'todos', fn ($query) => $query->where('estado', $estado))
                ->orderBy('id_solicitud')
                ->chunk(250, function ($rows) use ($out, $columns, $disabilityColumns, $sanitize): void {
                    foreach ($rows as $row) {
                        $hasNoDisability = strcasecmp(trim((string) $row->estudiante_tiene_discapacidad), 'No') === 0;

                        fputcsv($out, array_map(function (string $column) use ($row, $disabilityColumns, $hasNoDisability, $sanitize): string {
                            if ($hasNoDisability && in_array($column, $disabilityColumns, true)) {
                                return 'No aplica';
                            }

                            $value = $column === 'usuario'
                                ? (string) ($row->usuario?->email ?? '')
                                : (string) ($row->{$column} ?? '');

                            return $sanitize($value);
                        }, $columns), ';');
                    }
                });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function files(Request $request)
    {
        $estado = $request->query('estado', 'todos');
        abort_unless(in_array($estado, ['todos', ...Solicitud::ESTADOS], true), 422);

        return view('solicitudes.archivos', [
            'archivos' => ArchivoExcel::with('usuario')->latest()->get(),
            'solicitudes' => $this->solicitudesPorEstado($estado)->withQueryString(),
            'estadoFiltro' => $estado,
            'cursos' => $this->cursosDisponibles(),
        ]);
    }

    public function reopen(Solicitud $solicitud)
    {
        $resultado = DB::transaction(function () use ($solicitud): bool {
            $solicitud = Solicitud::query()->lockForUpdate()->findOrFail($solicitud->getKey());
            if ($solicitud->estado !== Solicitud::ESTADO_DENEGADO) {
                return false;
            }
            $solicitud->update(['estado' => Solicitud::ESTADO_EN_ESPERA]);

            return true;
        });

        if (! $resultado) {
            return back()->with('warning', 'Solo las solicitudes denegadas pueden reabrirse.');
        }

        Auditoria::registrar('reabrir', 'solicitud', $solicitud->id_solicitud, []);

        return back()->with('success', 'La solicitud volvió a quedar en espera.');
    }

    public function upload(Request $request)
    {
        $file = $request->validate(['archivo' => 'required|file|mimes:xls,xlsx,csv|max:20480'])['archivo'];
        $path = $file->store('solicitudes/excel');
        $archivo = ArchivoExcel::create(['nombre_original' => $file->getClientOriginalName(), 'ruta' => $path, 'mime_type' => $file->getClientMimeType(), 'tamano' => $file->getSize(), 'id_usuario' => auth()->id()]);
        Auditoria::registrar('subir', 'archivo_excel', $archivo->id_archivo_excel, ['nombre' => $archivo->nombre_original]);

        return back()->with('success', 'Archivo guardado correctamente.');
    }

    public function downloadFile(ArchivoExcel $archivo)
    {
        abort_unless(Storage::exists($archivo->ruta), 404);
        Auditoria::registrar('descargar', 'archivo_excel', $archivo->id_archivo_excel, ['nombre' => $archivo->nombre_original]);

        return Storage::download($archivo->ruta, $archivo->nombre_original);
    }

    public function destroyFile(ArchivoExcel $archivo)
    {
        Storage::delete($archivo->ruta);
        $archivo->delete();
        Auditoria::registrar('eliminar', 'archivo_excel', $archivo->id_archivo_excel, ['nombre' => $archivo->nombre_original]);

        return back()->with('success', 'Archivo eliminado correctamente.');
    }
}
