<?php

namespace App\Services\Cuentas;

use App\Models\Academico\Curso;
use App\Models\Auditoria;
use App\Models\Estudiante\CaracterizacionDiscapacidad;
use App\Models\Estudiante\Estudiante;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class CrearEstudiante
{
    /** @param array<string, mixed> $data */
    public function create(array $data): Estudiante
    {
        return DB::transaction(function () use ($data): Estudiante {
            $curso = Curso::query()->lockForUpdate()->findOrFail($data['id_curso']);
            if ($curso->cupo_maximo && $curso->estudiantes()->where('estado_estudiante', 'Activo')->count() >= $curso->cupo_maximo) {
                throw ValidationException::withMessages(['id_curso' => 'El curso ya alcanzó su cupo máximo.']);
            }

            $estado = $data['estado_estudiante'] ?? 'Activo';
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => 'Estudiante',
                'nom_rol' => 'Estudiante',
                'status' => $estado === 'Activo' ? 'Activo' : 'Inactivo',
                'estado' => $estado === 'Activo' ? 'Activo' : 'Inactivo',
            ]);

            $caracterizacion = null;
            if (($data['tiene_discapacidad'] ?? '0') === '1') {
                $caracterizacion = CaracterizacionDiscapacidad::create([
                    'tipo_discapacidad' => $data['tipo_discapacidad'],
                    'diagnostico' => $data['diagnostico'] ?? null,
                    'grado_discapacidad' => $data['grado_discapacidad'],
                    'permanencia' => $data['permanencia'],
                    'grado_atencion' => $data['grado_atencion'] ?? null,
                ]);
            }

            $estudiante = Estudiante::create([
                ...$data,
                'id_usuario' => $user->id_users,
                'id_caracterizacion' => $caracterizacion?->id_caracterizacion,
                'estado_estudiante' => $estado,
            ]);

            Auditoria::registrar('crear', 'estudiante', $estudiante->id_estudiante, [
                'id_usuario' => $user->id_users,
            ]);

            return $estudiante;
        });
    }
}
