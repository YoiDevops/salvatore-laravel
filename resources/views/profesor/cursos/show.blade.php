<x-layouts::app title="Detalle del curso">
    <div class="mx-auto max-w-7xl space-y-6">
        <a href="{{ route('profesor.cursos.index') }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-medium text-zinc-500 hover:text-[#9a761f]">
            <flux:icon name="arrow-left" class="size-4" /> Volver a cursos
        </a>

        <div class="rounded-2xl border border-[#d8dee8] bg-white p-6 shadow-[0_8px_24px_rgba(16,33,59,0.07)] dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                <div>
                    @php($enCurso = ($curso->ano_lectivo ?? null) == date('Y'))
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full bg-zinc-100 px-3 py-1 text-xs font-semibold text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">Curso {{ $curso->id_curso }}</span>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold uppercase tracking-wide {{ $enCurso ? 'bg-[#e8f2e8] text-[#2f6f48]' : 'bg-zinc-100 text-zinc-500 dark:bg-zinc-800' }}">
                            <span class="size-1.5 rounded-full {{ $enCurso ? 'bg-[#3f9d63]' : 'bg-zinc-400' }}"></span>
                            {{ $enCurso ? 'En ejecución' : ($curso->ano_lectivo ? 'Año '.$curso->ano_lectivo : 'Sin año lectivo') }}
                        </span>
                    </div>
                    <h2 class="mt-3 text-2xl font-bold text-zinc-900 dark:text-zinc-100">{{ $curso->nombre_curso }} &middot; {{ $curso->grado->nombre_grado ?? 'N/D' }}</h2>
                </div>

                <div class="text-left sm:text-right">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-zinc-400">Sede</p>
                    <p class="mt-1 font-semibold text-zinc-800 dark:text-zinc-100">{{ $curso->sede->nombre_sede ?? 'N/D' }}</p>
                </div>
            </div>

            <div class="mt-6 grid gap-4 sm:grid-cols-3">
                <div class="rounded-xl bg-[#f5f7fa] px-4 py-3 dark:bg-zinc-800">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-zinc-400">Total estudiantes</p>
                    <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-zinc-100">{{ $curso->estudiantes->count() }}</p>
                </div>
                <div class="rounded-xl bg-[#f5f7fa] px-4 py-3 dark:bg-zinc-800">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-zinc-400">Jornada</p>
                    <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-zinc-100">{{ $curso->jornada ?? 'N/D' }}</p>
                </div>
                <div class="rounded-xl bg-[#f5f7fa] px-4 py-3 dark:bg-zinc-800">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-zinc-400">Cupo máximo</p>
                    <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-zinc-100">{{ $curso->cupo_maximo ?? 'N/D' }}</p>
                </div>
            </div>
        </div>

        <section class="rounded-2xl border border-[#d8dee8] bg-white p-6 shadow-[0_8px_24px_rgba(16,33,59,0.07)] dark:border-zinc-800 dark:bg-zinc-900">
            <h3 class="font-semibold text-zinc-900 dark:text-zinc-100">Actividades por asignatura</h3>
            <p class="mt-1 text-sm text-zinc-500">Selecciona una asignatura para organizar actividades y registrar las notas de sus estudiantes.</p>
            @if ($cargas->isNotEmpty())
                <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($cargas as $carga)
                        <article class="rounded-xl border border-[#e6d6a8] bg-[#fffaf0] p-4 dark:border-[#665322] dark:bg-[#2e2714]">
                            <h4 class="font-semibold text-[#765b1a] dark:text-[#f0d98b]">{{ $carga->asignatura?->nombre_asignatura ?? 'Asignatura' }}</h4>
                            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">
                                Intensidad horaria: {{ $carga->intensidad_horaria ?? $carga->asignatura?->intensidad_horaria ?? 'N/D' }}
                            </p>
                            <div class="mt-4 flex flex-wrap gap-2">
                                <flux:button
                                    class="crud-action-button"
                                    size="sm"
                                    href="{{ route('profesor.cursos.actividades.index', ['curso' => $curso->id_curso, 'carga' => $carga->id_carga]) }}"
                                    wire:navigate
                                >Gestionar actividades</flux:button>
                                <flux:button
                                    class="crud-action-button"
                                    size="sm"
                                    href="{{ route('profesor.cursos.cargas.planilla', ['curso' => $curso->id_curso, 'carga' => $carga->id_carga]) }}"
                                    wire:navigate
                                >Planilla de notas</flux:button>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-300">No tienes asignaturas asignadas en este curso.</p>
            @endif
        </section>

        <div class="rounded-2xl border border-[#d8dee8] bg-white shadow-[0_8px_24px_rgba(16,33,59,0.07)] dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-center justify-between border-b border-zinc-100 p-6 dark:border-zinc-800">
                <div>
                    <h3 class="font-semibold text-zinc-900 dark:text-zinc-100">Estudiantes del curso</h3>
                    <p class="mt-1 text-sm text-zinc-500">Listado de estudiantes matriculados.</p>
                </div>
            </div>
            <div class="overflow-x-auto" role="region" aria-label="Información del curso; desliza horizontalmente para ver más columnas" tabindex="0">
                <p class="mb-2 px-4 pt-4 text-xs text-zinc-500 lg:hidden dark:text-zinc-400">Desliza la tabla hacia los lados para ver todas las columnas.</p>
                <table class="w-full text-left text-sm">
                    <thead class="bg-zinc-50 dark:bg-zinc-800/60">
                        <tr>
                            <th class="p-4 text-xs font-semibold uppercase tracking-wide text-zinc-500">Estudiante &amp; documento</th>
                            <th class="p-4 text-xs font-semibold uppercase tracking-wide text-zinc-500">Género</th>
                            <th class="p-4 text-xs font-semibold uppercase tracking-wide text-zinc-500">Fecha nacimiento</th>
                            <th class="p-4 text-xs font-semibold uppercase tracking-wide text-zinc-500">Estado</th>
                            <th class="p-4 text-xs font-semibold uppercase tracking-wide text-zinc-500 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @forelse($curso->estudiantes as $estudiante)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/40">
                                <td class="p-4">
                                    <p class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $estudiante->nombres_estudiante }} {{ $estudiante->apellidos_estudiante }}</p>
                                    <p class="text-xs text-zinc-500">{{ $estudiante->tipo_documento }} {{ $estudiante->documento_identidad }}</p>
                                </td>
                                <td class="p-4 text-zinc-600 dark:text-zinc-300">{{ $estudiante->genero ?? 'N/D' }}</td>
                                <td class="p-4 text-zinc-600 dark:text-zinc-300">{{ $estudiante->fecha_nacimiento ?? 'N/D' }}</td>
                                <td class="p-4">
                                    <span class="rounded-full bg-[#e8f2e8] px-3 py-1 text-xs font-semibold text-[#2f6f48]">{{ $estudiante->estado_estudiante ?? 'Activo' }}</span>
                                </td>
                                <td class="p-4 text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <flux:button class="crud-action-button" size="sm" href="{{ route('profesor.estudiantes.show', $estudiante->id_estudiante) }}" wire:navigate>Ver</flux:button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-0">
                                    <x-profesor.empty-state
                                        icon="academic-cap"
                                        title="Sin estudiantes matriculados"
                                        description="Cuando se matriculen estudiantes en este curso, aparecerán aquí."
                                    />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts::app>
