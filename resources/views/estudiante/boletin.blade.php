<x-layouts::app title="Mi boletín">
    <div class="mx-auto max-w-6xl space-y-6 p-4 sm:p-6">
        <div class="flex flex-col gap-4 rounded-2xl border border-[#e8d6a8] bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[.18em] text-[#987019]">Institución Educativa Salvatore</p>
                <h1 class="mt-2 text-3xl font-black text-zinc-900 dark:text-zinc-100">Mi boletín</h1>
                <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-300">
                    {{ $estudiante->nombres_estudiante }} {{ $estudiante->apellidos_estudiante }}
                    · {{ $estudiante->curso?->nombre_curso ?? 'Sin curso asignado' }}
                    · Año lectivo {{ $estudiante->curso?->ano_lectivo ?? 'N/D' }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2 print:hidden">
                <a href="{{ route('estudiante.dashboard') }}" class="rounded-xl border border-zinc-300 px-4 py-2 text-sm font-semibold text-zinc-700 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">Volver</a>
                <button type="button" onclick="window.print()" class="rounded-xl bg-[#9a761f] px-4 py-2 text-sm font-bold text-white hover:bg-[#80621a]">Imprimir / PDF</button>
            </div>
        </div>

        <form method="GET" action="{{ route('estudiante.boletin') }}" class="flex flex-col gap-3 rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900 sm:flex-row sm:items-end">
            <div class="w-full sm:max-w-sm">
                <label for="periodo" class="mb-1 block text-sm font-semibold text-zinc-800 dark:text-zinc-200">Periodo académico</label>
                <select id="periodo" name="periodo" class="w-full rounded-xl border border-zinc-300 bg-white px-3 py-2.5 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                    @foreach ($periodos as $periodo)
                        <option value="{{ $periodo->id_periodo }}" @selected(! $esFinal && $periodoActual?->id_periodo === $periodo->id_periodo)>
                            {{ $periodo->nombre_periodo }} · {{ number_format((float) $periodo->porcentaje_periodo, 0) }}%
                        </option>
                    @endforeach
                    <option value="final" @selected($esFinal)>Final del año lectivo</option>
                </select>
            </div>
            <button type="submit" class="rounded-xl border border-[#d6bb73] bg-[#fff9e8] px-5 py-2.5 text-sm font-bold text-[#765b1a] hover:bg-[#fff2c7] dark:border-[#665322] dark:bg-[#2e2714] dark:text-[#f0d98b]">Consultar</button>
        </form>

        @if ($esFinal)
            <div role="status" class="rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900 dark:border-sky-900 dark:bg-sky-950 dark:text-sky-200">
                La nota final usa los periodos con ponderación mayor que cero. Los periodos de nivelación u otros con 0% no se incluyen en la definitiva.
            </div>
        @elseif (! $periodoActual)
            <div role="status" class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">
                No hay periodos académicos configurados para el año lectivo de tu curso.
            </div>
        @else
            <div class="rounded-xl border border-[#e8d6a8] bg-[#fffaf0] px-4 py-3 text-sm text-[#765b1a] dark:border-[#665322] dark:bg-[#2e2714] dark:text-[#f0d98b]">
                Periodo consultado: <strong>{{ $periodoActual->nombre_periodo }}</strong>
            </div>
        @endif

        @forelse ($asignaturas->groupBy(fn ($asignatura) => $asignatura->area?->nombre_area ?? 'Sin área') as $nombreArea => $materias)
            @php
                $area = $materias->first()->area;
            @endphp
            <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-zinc-100 bg-zinc-50 px-5 py-4 dark:border-zinc-800 dark:bg-zinc-800/50">
                    <h2 class="text-lg font-bold text-zinc-900 dark:text-zinc-100">{{ $nombreArea }}</h2>
                    @if ($area)
                        @php
                            $notaArea = $notasAreas->get($area->id_area);
                        @endphp
                        <p class="text-sm font-semibold text-zinc-700 dark:text-zinc-200">
                            Nota del área:
                            <span class="text-lg">{{ $notaArea && $notaArea['nota'] !== null ? number_format($notaArea['nota'], 1) : '—' }}</span>
                            @if ($notaArea && $notaArea['desempeno'])
                                · {{ $notaArea['desempeno'] === 'Basico' ? 'Básico' : $notaArea['desempeno'] }}
                            @endif
                            @if ($notaArea && $notaArea['incompleto'])
                                <span class="ml-1 text-xs font-medium text-amber-700 dark:text-amber-300">(incompleta)</span>
                            @endif
                        </p>
                    @endif
                </div>

                <div class="divide-y divide-zinc-100 dark:divide-zinc-800">
                    @foreach ($materias as $asignatura)
                        @php
                            $resultado = $notasAsignaturas->get($asignatura->id_asignatura);
                            $cargasMateria = $cargasPorAsignatura->get($asignatura->id_asignatura, collect());
                            $docentes = $cargasMateria->map(fn ($carga) => trim(($carga->profesor?->nombres_profesor ?? '').' '.($carga->profesor?->apellidos_profesor ?? '')))
                                ->filter()
                                ->unique()
                                ->values();
                            $horas = $cargasMateria->pluck('intensidad_horaria')->filter()->unique()->implode(', ');
                            $indicadoresMateria = $asignatura->indicadoresLogro;
                            if (! $esFinal && $periodoActual) {
                                $indicadoresMateria = $indicadoresMateria->where('id_periodo', $periodoActual->id_periodo);
                            }
                        @endphp
                        <article class="p-5">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div>
                                    <h3 class="text-base font-bold text-zinc-900 dark:text-zinc-100">{{ $asignatura->nombre_asignatura }}</h3>
                                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">
                                        Docente: {{ $docentes->isNotEmpty() ? $docentes->join(', ') : 'Sin asignar' }}
                                        · Intensidad horaria: {{ $horas !== '' ? $horas : 'N/D' }}
                                    </p>
                                </div>
                                <div class="shrink-0 rounded-xl bg-[#fff9e8] px-4 py-2 text-right dark:bg-[#2e2714]">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-[#987019]">Nota {{ $esFinal ? 'final' : 'del periodo' }}</p>
                                    <p class="text-xl font-black text-zinc-900 dark:text-zinc-100">
                                        {{ $resultado && $resultado['nota'] !== null ? number_format($resultado['nota'], 1) : '—' }}
                                        @if ($resultado && $resultado['desempeno'])
                                            <span class="text-sm font-semibold">{{ $resultado['desempeno'] === 'Basico' ? 'Básico' : $resultado['desempeno'] }}</span>
                                        @endif
                                    </p>
                                </div>
                            </div>

                            @if ($resultado && $resultado['incompleto'])
                                <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800 dark:bg-amber-950 dark:text-amber-200">
                                    Esta nota está incompleta.
                                    @if ($esFinal)
                                        Periodos ponderados pendientes: {{ $resultado['faltantes'] }}.
                                    @else
                                        Actividades pendientes: {{ $resultado['faltantes'] }}. Porcentaje faltante: {{ number_format($resultado['porcentaje_faltante'], 2) }}%.
                                    @endif
                                </p>
                            @endif

                            <div class="mt-4 overflow-x-auto">
                                <table class="w-full min-w-[34rem] text-left text-sm">
                                    <thead class="bg-zinc-50 text-xs uppercase tracking-wide text-zinc-500 dark:bg-zinc-800/60">
                                        <tr>
                                            @if ($esFinal)
                                                <th class="px-3 py-2">Periodo</th>
                                            @endif
                                            <th class="px-3 py-2">Indicador de logro</th>
                                            <th class="px-3 py-2 text-right">Nota</th>
                                            <th class="px-3 py-2">Actividades</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                                        @forelse ($indicadoresMateria as $indicador)
                                            @php
                                                $calificacion = $indicador->calificaciones->firstWhere('id_estudiante', $estudiante->id_estudiante);
                                            @endphp
                                            <tr>
                                                @if ($esFinal)
                                                    <td class="px-3 py-3 text-zinc-600 dark:text-zinc-300">{{ $indicador->periodo?->nombre_periodo ?? 'N/D' }}</td>
                                                @endif
                                                <td class="px-3 py-3 text-zinc-700 dark:text-zinc-200">
                                                    @if ($indicador->codigo_logro)
                                                        <span class="font-semibold">{{ $indicador->codigo_logro }} — </span>
                                                    @endif
                                                    {{ $indicador->descripcion_logro }}
                                                </td>
                                                <td class="px-3 py-3 text-right font-semibold text-zinc-900 dark:text-zinc-100">
                                                    {{ $calificacion ? number_format((float) $calificacion->nota, 2) : '—' }}
                                                </td>
                                                <td class="px-3 py-3">
                                                    @forelse ($indicador->actividades as $actividad)
                                                        @php($notaActividad = $actividad->notas->firstWhere('id_estudiante', $estudiante->id_estudiante))
                                                        <div class="mb-1 last:mb-0">
                                                            <span class="font-medium text-zinc-700 dark:text-zinc-200">{{ $actividad->nombre }}</span>
                                                            <span class="text-xs text-zinc-500">({{ number_format((float) $actividad->porcentaje, 2) }}%)</span>
                                                            <span class="ml-1 font-semibold">{{ $notaActividad ? number_format((float) $notaActividad->nota, 2) : '—' }}</span>
                                                        </div>
                                                    @empty
                                                        <span class="text-zinc-400">—</span>
                                                    @endforelse
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ $esFinal ? 4 : 3 }}" class="px-3 py-4 text-center text-zinc-500">
                                                    No hay indicadores registrados para esta consulta.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="rounded-2xl border border-dashed border-zinc-300 bg-white p-8 text-center text-zinc-600 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300">
                Aún no tienes asignaturas vinculadas a tu curso. Contacta a la institución.
            </div>
        @endforelse
    </div>

    <style>
        @media print {
            body, [data-flux-main] { background: white !important; }
            .print\:hidden, header, nav, footer, [data-flux-sidebar] { display: none !important; }
            main { padding: 0 !important; }
            section, article { break-inside: avoid; box-shadow: none !important; }
        }
    </style>
</x-layouts::app>
