<x-layouts::app title="Actividades académicas">
    <div class="mx-auto max-w-7xl space-y-6">
        <a href="{{ route('profesor.cursos.show', $curso->id_curso) }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-medium text-zinc-500 hover:text-[#9a761f]">
            <flux:icon name="arrow-left" class="size-4" /> Volver al curso
        </a>

        <section class="rounded-2xl border border-[#d8dee8] bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-semibold uppercase tracking-[.18em] text-[#9a761f]">Curso {{ $curso->nombre_curso }}</p>
            <h1 class="mt-2 text-2xl font-bold text-zinc-900 dark:text-zinc-100">Actividades y porcentajes</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">Las actividades pertenecen a tu carga, asignatura e indicador. Las notas del indicador y de la asignatura se calculan automáticamente.</p>
        </section>

        @if (session('success'))
            <div role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
                <ul class="list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="GET" action="{{ route('profesor.cursos.actividades.index', $curso->id_curso) }}" class="grid gap-4 rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-800 dark:bg-zinc-900 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
            <div>
                <label for="carga" class="mb-1 block text-sm font-semibold text-zinc-800 dark:text-zinc-200">Mi asignatura</label>
                <select id="carga" name="carga" class="w-full rounded-xl border border-zinc-300 bg-white px-3 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    @foreach ($cargas as $opcionCarga)
                        <option value="{{ $opcionCarga->id_carga }}" @selected($carga?->id_carga === $opcionCarga->id_carga)>
                            {{ $opcionCarga->asignatura?->nombre_asignatura ?? 'Asignatura' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="periodo" class="mb-1 block text-sm font-semibold text-zinc-800 dark:text-zinc-200">Periodo vigente</label>
                <select id="periodo" name="periodo" class="w-full rounded-xl border border-zinc-300 bg-white px-3 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100" @disabled($periodos->isEmpty())>
                    @foreach ($periodos as $opcionPeriodo)
                        <option value="{{ $opcionPeriodo->id_periodo }}" @selected($periodo?->id_periodo === $opcionPeriodo->id_periodo)>{{ $opcionPeriodo->nombre_periodo }}</option>
                    @endforeach
                </select>
            </div>
            <flux:button type="submit" variant="primary">Consultar</flux:button>
        </form>

        @if (! $periodo)
            <div role="status" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">
                No hay un periodo vigente para el año lectivo de este curso. No se pueden crear actividades ni registrar notas.
            </div>
        @elseif ($indicadores->isEmpty())
            <div role="status" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">
                Aún no hay indicadores de logro para esta asignatura. Contacta al administrador.
            </div>
        @else
            <section class="rounded-2xl border border-[#d8dee8] bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">{{ $carga->asignatura?->nombre_asignatura }}</h2>
                        <p class="text-sm text-zinc-500">{{ $periodo->nombre_periodo }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <flux:button
                            href="{{ route('profesor.cursos.cargas.planilla', ['curso' => $curso->id_curso, 'carga' => $carga->id_carga, 'periodo' => $periodo->id_periodo]) }}"
                            variant="primary"
                        >Abrir planilla</flux:button>
                        <flux:button
                            href="{{ route('profesor.cursos.cargas.actividades.create', ['curso' => $curso->id_curso, 'carga' => $carga->id_carga, 'periodo' => $periodo->id_periodo]) }}"
                            variant="ghost"
                        >Crear actividad</flux:button>
                    </div>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl bg-zinc-50 p-4 dark:bg-zinc-800">
                        <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Porcentaje asignado</p>
                        <p class="mt-1 text-2xl font-bold text-zinc-900 dark:text-zinc-100">{{ number_format($porcentajeAsignado, 2) }}%</p>
                    </div>
                    <div class="rounded-xl {{ $porcentajePendiente > 0 ? 'bg-amber-50 dark:bg-amber-950' : 'bg-green-50 dark:bg-green-950' }} p-4">
                        <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500">Estado de ponderación</p>
                        <p class="mt-1 text-sm font-semibold {{ $porcentajePendiente > 0 ? 'text-amber-800 dark:text-amber-200' : 'text-green-800 dark:text-green-200' }}">
                            @if ($porcentajeAsignado < 100)
                                Faltan {{ number_format($porcentajePendiente, 2) }}% por asignar.
                            @elseif ($porcentajeAsignado === 100.0)
                                El porcentaje está completo.
                            @else
                                El total supera el 100%; revisa las actividades existentes.
                            @endif
                        </p>
                    </div>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-[#d8dee8] bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <div class="border-b border-zinc-100 p-5 dark:border-zinc-800">
                    <h2 class="font-semibold text-zinc-900 dark:text-zinc-100">Actividades del periodo</h2>
                    <p class="mt-1 text-sm text-zinc-500">Tareas, quices, exámenes, talleres y otras evaluaciones.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[48rem] text-left text-sm">
                        <thead class="bg-zinc-50 text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:bg-zinc-800/60">
                            <tr>
                                <th class="p-4">Actividad</th>
                                <th class="p-4">Indicador</th>
                                <th class="p-4">Fecha</th>
                                <th class="p-4 text-right">Porcentaje</th>
                                <th class="p-4 text-right">Notas</th>
                                <th class="p-4 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            @forelse ($actividades as $actividad)
                                <tr>
                                    <td class="p-4">
                                        <p class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $actividad->nombre }}</p>
                                        @if ($actividad->descripcion)<p class="mt-1 max-w-sm text-xs text-zinc-500">{{ $actividad->descripcion }}</p>@endif
                                    </td>
                                    <td class="p-4 text-zinc-600 dark:text-zinc-300">
                                        {{ $actividad->indicador?->codigo_logro ?? 'Indicador' }}
                                        <span class="block max-w-xs text-xs">{{ \Illuminate\Support\Str::limit($actividad->indicador?->descripcion_logro, 80) }}</span>
                                    </td>
                                    <td class="p-4 text-zinc-600 dark:text-zinc-300">{{ $actividad->fecha?->format('d/m/Y') ?? 'Sin fecha' }}</td>
                                    <td class="p-4 text-right font-semibold">{{ number_format((float) $actividad->porcentaje, 2) }}%</td>
                                    <td class="p-4 text-right">{{ $actividad->notas_count }}</td>
                                    <td class="p-4">
                                        <div class="flex flex-col items-end gap-2">
                                            <flux:button
                                                size="sm"
                                                variant="ghost"
                                                href="{{ route('profesor.cursos.cargas.actividades.edit', ['curso' => $curso->id_curso, 'carga' => $carga->id_carga, 'actividad' => $actividad->id_actividad]) }}"
                                            >Editar</flux:button>
                                            <form method="POST" action="{{ route('profesor.cursos.cargas.actividades.destroy', ['curso' => $curso->id_curso, 'carga' => $carga->id_carga, 'actividad' => $actividad->id_actividad]) }}" class="flex items-center gap-2">
                                                @csrf
                                                @method('DELETE')
                                                <label class="inline-flex items-center gap-1 text-xs text-zinc-500">
                                                    <input type="checkbox" name="confirmar" value="1" required class="rounded border-zinc-300 text-[#9a761f] focus:ring-[#9a761f]">
                                                    Confirmo eliminar
                                                </label>
                                                <button type="submit" class="rounded-lg border border-red-200 px-2.5 py-1 text-xs font-semibold text-red-700 hover:bg-red-50 dark:border-red-900 dark:text-red-300 dark:hover:bg-red-950">Eliminar</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="p-8 text-center text-sm text-zinc-500">Aún no hay actividades para este periodo.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-layouts::app>
