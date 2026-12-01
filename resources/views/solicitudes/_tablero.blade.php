@php
    $estadoTexto = ['en espera' => 'En espera', 'aprobado' => 'Aprobado', 'denegado' => 'Denegado'];
    $estadoClases = [
        'en espera' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300',
        'aprobado' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300',
        'denegado' => 'bg-red-100 text-red-800 dark:bg-red-950/50 dark:text-red-300',
    ];
    $valor = fn ($value) => filled($value) ? $value : 'No registrado';
@endphp

<section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-semibold">Solicitudes</h2>
        @if (($estadoFiltro ?? null) && $estadoFiltro !== 'todos')
            <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $estadoClases[$estadoFiltro] ?? 'bg-zinc-100 text-zinc-700' }}">
                {{ $estadoTexto[$estadoFiltro] ?? ucfirst($estadoFiltro) }}
            </span>
        @endif
    </div>
    <p class="mt-2 text-xs text-zinc-500 lg:hidden dark:text-zinc-400">Desliza la tabla hacia los lados para ver todas las columnas.</p>

    <div class="mt-4 overflow-x-auto" role="region" aria-label="Solicitudes; desliza horizontalmente para ver más columnas" tabindex="0">
        <table class="w-full min-w-[620px] text-left text-sm">
            <thead class="border-b border-zinc-200 text-xs uppercase text-zinc-500 dark:border-zinc-800">
                <tr>
                    <th class="p-3">Documento</th>
                    <th class="p-3">Nombre</th>
                    <th class="p-3">Género</th>
                    <th class="p-3">Fecha de solicitud</th>
                    <th class="p-3">Detalle</th>
                    @if ($mostrarAcciones)
                        <th class="p-3 text-right">Acciones</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($solicitudes as $s)
                    @php($modalId = 'solicitud-detalle-'.$s->getKey())
                    <tr class="border-b border-zinc-100 transition hover:bg-zinc-50 dark:border-zinc-800 dark:hover:bg-zinc-800/60">
                        <td class="p-3 font-medium">{{ $s->estudiante_tipo_documento }} {{ $s->estudiante_numero_documento }}</td>
                        <td class="p-3">{{ $s->estudiante_nombres }} {{ $s->estudiante_apellidos }}</td>
                        <td class="p-3">{{ $s->estudiante_genero }}</td>
                        <td class="p-3 whitespace-nowrap">{{ $s->created_at?->format('d/m/Y H:i') ?? 'No registrada' }}</td>
                        <td class="p-3">
                            <button type="button" aria-haspopup="dialog" aria-controls="{{ $modalId }}" onclick="document.getElementById('{{ $modalId }}').showModal()" class="rounded-lg border border-zinc-300 px-3 py-2 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">
                                Ver detalle
                            </button>
                        </td>
                        @if ($mostrarAcciones)
                            <td class="p-3 text-right">
                                <div class="flex flex-wrap justify-end gap-2">
                                        <button type="button" aria-haspopup="dialog" aria-controls="solicitud-aprobar-{{ $s->getKey() }}" onclick="document.getElementById('solicitud-aprobar-{{ $s->getKey() }}').showModal()" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">
                                            Aceptar
                                        </button>
                                    <form method="POST" action="{{ route('administrativo.solicitudes.estado', $s) }}" data-confirm-title="Denegar solicitud" data-confirm-message="La solicitud de {{ $s->estudiante_nombres }} {{ $s->estudiante_apellidos }} se marcará como denegada y no se creará una cuenta." data-confirm-label="Denegar" data-confirm-tone="danger">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="estado" value="denegado">
                                        <button type="submit" aria-label="Denegar la solicitud de {{ $s->estudiante_nombres }} {{ $s->estudiante_apellidos }}" class="rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-red-700">Denegar</button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $mostrarAcciones ? 6 : 5 }}" class="p-6 text-center text-zinc-500">No hay solicitudes en esta categoría.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $solicitudes->links() }}
</section>

@foreach($solicitudes as $s)
    @php($modalId = 'solicitud-detalle-'.$s->getKey())
    <dialog id="{{ $modalId }}" aria-labelledby="{{ $modalId }}-title" class="m-auto max-h-[90vh] w-[min(58rem,calc(100vw-2rem))] max-w-none rounded-2xl border border-zinc-200 bg-white p-0 text-zinc-900 shadow-2xl backdrop:bg-zinc-950/70 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
        <div class="flex max-h-[90vh] flex-col">
            <div class="flex items-start justify-between gap-4 border-b border-zinc-200 px-5 py-4 dark:border-zinc-800">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-[#9a761f]">Detalle de solicitud</p>
                    <h2 id="{{ $modalId }}-title" class="mt-1 break-words text-lg font-semibold">{{ $s->estudiante_nombres }} {{ $s->estudiante_apellidos }}</h2>
                </div>
                <button type="button" class="rounded-lg p-2 text-xl leading-none text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-800 dark:hover:bg-zinc-800 dark:hover:text-zinc-100" onclick="document.getElementById('{{ $modalId }}').close()" aria-label="Cerrar ventana">&times;</button>
            </div>

            <div class="overflow-y-auto px-5 py-5">
                <div class="grid gap-5 lg:grid-cols-2">
                    <section>
                        <h3 class="mb-3 text-sm font-semibold">Datos del estudiante</h3>
                        <dl class="grid gap-3 sm:grid-cols-2">
                            <div><dt class="text-xs text-zinc-500">Documento</dt><dd class="mt-1 text-sm">{{ $s->estudiante_tipo_documento }} {{ $s->estudiante_numero_documento }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Fecha de nacimiento</dt><dd class="mt-1 text-sm">{{ $s->estudiante_fecha_nacimiento?->format('d/m/Y') ?? 'No registrado' }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Género</dt><dd class="mt-1 text-sm">{{ $valor($s->estudiante_genero) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Tipo de sangre</dt><dd class="mt-1 text-sm">{{ $valor($s->estudiante_tipo_sangre) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Lugar de nacimiento</dt><dd class="mt-1 text-sm">{{ $valor($s->estudiante_lugar_nacimiento) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">EPS</dt><dd class="mt-1 text-sm">{{ $valor($s->estudiante_eps) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Estado reportado</dt><dd class="mt-1 text-sm">{{ $valor($s->estudiante_estado) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Discapacidad</dt><dd class="mt-1 text-sm">{{ $valor($s->estudiante_tiene_discapacidad) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Tipo de discapacidad</dt><dd class="mt-1 text-sm">{{ $valor($s->estudiante_tipo_discapacidad) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Diagnóstico</dt><dd class="mt-1 text-sm">{{ $valor($s->estudiante_diagnostico_discapacidad) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Grado</dt><dd class="mt-1 text-sm">{{ $valor($s->estudiante_grado_discapacidad) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Permanencia</dt><dd class="mt-1 text-sm">{{ $valor($s->estudiante_permanencia_discapacidad) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Grado de atención</dt><dd class="mt-1 text-sm">{{ $valor($s->estudiante_grado_atencion) }}</dd></div>
                        </dl>
                    </section>

                    <section>
                        <h3 class="mb-3 text-sm font-semibold">Padre o acudiente</h3>
                        <dl class="grid gap-3 sm:grid-cols-2">
                            <div><dt class="text-xs text-zinc-500">Documento</dt><dd class="mt-1 text-sm">{{ $valor($s->acudiente_tipo_documento) }} {{ $valor($s->acudiente_numero_documento) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Nombre</dt><dd class="mt-1 text-sm">{{ $valor($s->acudiente_nombres) }} {{ $valor($s->acudiente_apellidos) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Género</dt><dd class="mt-1 text-sm">{{ $valor($s->acudiente_genero) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Parentesco</dt><dd class="mt-1 text-sm">{{ $valor($s->acudiente_parentesco) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Fecha de nacimiento</dt><dd class="mt-1 text-sm">{{ $s->acudiente_fecha_nacimiento?->format('d/m/Y') ?? 'No registrado' }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Teléfono</dt><dd class="mt-1 text-sm">{{ $valor($s->acudiente_telefono) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Correo</dt><dd class="mt-1 break-words text-sm">{{ $valor($s->acudiente_correo) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Dirección</dt><dd class="mt-1 text-sm">{{ $valor($s->acudiente_direccion) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Lugar de trabajo</dt><dd class="mt-1 text-sm">{{ $valor($s->acudiente_lugar_trabajo) }}</dd></div>
                            <div><dt class="text-xs text-zinc-500">Ocupación</dt><dd class="mt-1 text-sm">{{ $valor($s->acudiente_ocupacion) }}</dd></div>
                        </dl>
                    </section>
                </div>

                <section class="mt-6 rounded-xl border border-zinc-200 bg-zinc-50 p-4 dark:border-zinc-700 dark:bg-zinc-800/60">
                    <h3 class="mb-3 text-sm font-semibold">Datos de la solicitud y acceso</h3>
                    <dl class="grid gap-3 sm:grid-cols-2">
                        <div><dt class="text-xs text-zinc-500">Número de solicitud</dt><dd class="mt-1 text-sm">#{{ $s->id_solicitud }}</dd></div>
                        <div><dt class="text-xs text-zinc-500">Fecha de recepción</dt><dd class="mt-1 text-sm">{{ $s->created_at?->format('d/m/Y H:i') ?? 'No registrada' }}</dd></div>
                        <div><dt class="text-xs text-zinc-500">Tipo de registro</dt><dd class="mt-1 text-sm">Inscripción de estudiante con acudiente</dd></div>
                        <div><dt class="text-xs text-zinc-500">Rol al aprobar</dt><dd class="mt-1 text-sm">Estudiante</dd></div>
                        <div>
                            <dt class="text-xs text-zinc-500">Asignación académica</dt>
                            <dd class="mt-1 text-sm">
                                @if ($s->usuario?->estudiante?->curso)
                                    {{ $s->usuario->estudiante->curso->nombre_curso }}
                                    @if ($s->usuario->estudiante->curso->grado)
                                        · {{ $s->usuario->estudiante->curso->grado->nombre_grado }}
                                    @endif
                                @elseif ($s->estado === 'en espera')
                                    Se selecciona al aprobar la solicitud.
                                @else
                                    Pendiente de asignación desde la ficha del estudiante.
                                @endif
                            </dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs text-zinc-500">Cuenta de acceso</dt>
                            <dd class="mt-1 break-words text-sm">
                                @if ($s->usuario)
                                    {{ $s->usuario->email }} · {{ $s->usuario->effective_role }} · {{ $s->usuario->effective_status }}
                                @else
                                    Se creará al aprobar la solicitud.
                                @endif
                            </dd>
                        </div>
                    </dl>
                </section>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-zinc-200 px-5 py-4 dark:border-zinc-800">
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $estadoClases[$s->estado] ?? 'bg-zinc-100 text-zinc-700' }}">
                    Estado: {{ $estadoTexto[$s->estado] ?? ucfirst($s->estado ?? '') }}
                </span>
                <div class="flex flex-wrap justify-end gap-2">
                    @if ($mostrarAcciones)
                        <button type="button" aria-haspopup="dialog" aria-controls="solicitud-aprobar-{{ $s->getKey() }}" onclick="document.getElementById('solicitud-aprobar-{{ $s->getKey() }}').showModal()" class="rounded-lg bg-emerald-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-emerald-700">
                            Aprobar
                        </button>
                        <form method="POST" action="{{ route('administrativo.solicitudes.estado', $s) }}" data-confirm-title="Denegar solicitud" data-confirm-message="La solicitud de {{ $s->estudiante_nombres }} {{ $s->estudiante_apellidos }} se marcará como denegada y no se creará una cuenta." data-confirm-label="Denegar" data-confirm-tone="danger">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="estado" value="denegado">
                            <button type="submit" aria-label="Denegar la solicitud de {{ $s->estudiante_nombres }} {{ $s->estudiante_apellidos }}" class="rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-red-700">Denegar</button>
                        </form>
                    @endif
                    @if ($s->estado === 'denegado')
                        <form method="POST" action="{{ route('administrativo.solicitudes.reabrir', $s) }}" data-confirm-title="Reabrir solicitud" data-confirm-message="La solicitud volverá a quedar en espera." data-confirm-label="Reabrir">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded-lg border border-amber-400 px-3 py-2 text-xs font-semibold text-amber-700 transition hover:bg-amber-50 dark:text-amber-300 dark:hover:bg-amber-950/30">Reabrir</button>
                        </form>
                    @endif
                    <button type="button" aria-label="Cerrar los detalles de la solicitud" class="rounded-lg border border-zinc-300 px-3 py-2 text-xs font-semibold text-zinc-700 transition hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800" onclick="document.getElementById('{{ $modalId }}').close()">Cerrar</button>
                </div>
            </div>
        </div>
    </dialog>

    @if ($mostrarAcciones)
        <dialog id="solicitud-aprobar-{{ $s->getKey() }}" aria-labelledby="solicitud-aprobar-{{ $s->getKey() }}-title" class="m-auto max-h-[90vh] w-[min(34rem,calc(100vw-2rem))] max-w-none rounded-2xl border border-zinc-200 bg-white p-0 text-zinc-900 shadow-2xl backdrop:bg-zinc-950/70 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100">
            <form method="POST" action="{{ route('administrativo.solicitudes.estado', $s) }}" class="space-y-5 p-5 sm:p-6">
                @csrf
                @method('PATCH')
                <input type="hidden" name="estado" value="aprobado">
                <input type="hidden" name="role" value="Estudiante">

                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.14em] text-[#9a761f]">Aprobación de inscripción</p>
                    <h2 id="solicitud-aprobar-{{ $s->getKey() }}-title" class="mt-1 text-lg font-semibold">Asigna el curso del estudiante</h2>
                    <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-300">
                        Al confirmar, se activará su cuenta y se creará su ficha de estudiante con el curso y grado seleccionados. Se enviarán los datos de acceso al correo del acudiente.
                    </p>
                </div>

                <div>
                    <label for="solicitud-curso-{{ $s->getKey() }}" class="mb-1.5 block text-sm font-medium">Curso y grado</label>
                    <select id="solicitud-curso-{{ $s->getKey() }}" name="id_curso" required class="w-full rounded-xl border border-zinc-300 bg-white px-3 py-3 text-sm text-zinc-900 outline-none focus:border-[#c49a35] focus:ring-2 focus:ring-[#c49a35]/20 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-100">
                        <option value="">Selecciona el curso del estudiante</option>
                        @foreach ($cursos as $curso)
                            <option value="{{ $curso->id_curso }}">
                                {{ $curso->nombre_curso }} — {{ $curso->grado?->nombre_grado ?? 'Grado sin nombre' }}
                                @if ($curso->ano_lectivo) · {{ $curso->ano_lectivo }}@endif
                            </option>
                        @endforeach
                    </select>
                    @if ($cursos->isEmpty())
                        <p class="mt-2 text-sm text-amber-700 dark:text-amber-300">Primero crea los cursos y sus grados desde el panel del Administrador para poder aprobar y asignar esta matrícula.</p>
                    @endif
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-zinc-200 pt-4 sm:flex-row sm:justify-end dark:border-zinc-800">
                    <button type="button" onclick="document.getElementById('solicitud-aprobar-{{ $s->getKey() }}').close()" class="rounded-xl border border-zinc-300 px-4 py-2.5 text-sm font-semibold text-zinc-700 hover:bg-zinc-100 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">Cancelar</button>
                    <button type="submit" @disabled($cursos->isEmpty()) class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50">Aprobar y asignar curso</button>
                </div>
            </form>
        </dialog>
    @endif
@endforeach
