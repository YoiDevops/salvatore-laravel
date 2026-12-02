<x-layouts::app title="Planilla de notas">
    <div class="mx-auto max-w-[90rem] space-y-6">
        <a href="{{ route('profesor.cursos.actividades.index', ['curso' => $curso->id_curso, 'carga' => $carga->id_carga, 'periodo' => $periodo->id_periodo]) }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-medium text-zinc-500 hover:text-[#9a761f]">
            <flux:icon name="arrow-left" class="size-4" /> Volver a actividades
        </a>

        <section class="rounded-2xl border border-[#d8dee8] bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-semibold uppercase tracking-[.18em] text-[#9a761f]">Curso {{ $curso->nombre_curso }} · {{ $periodo->nombre_periodo }}</p>
            <div class="mt-2 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <flux:heading size="xl">Planilla de notas</flux:heading>
                    <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $carga->asignatura?->nombre_asignatura }} · Rango permitido: {{ number_format((float) $notaMinima, 1) }}–{{ number_format((float) $notaMaxima, 1) }}.</p>
                </div>
                <flux:button href="{{ route('profesor.cursos.actividades.index', ['curso' => $curso->id_curso, 'carga' => $carga->id_carga, 'periodo' => $periodo->id_periodo]) }}" variant="ghost">Gestionar actividades</flux:button>
            </div>
        </section>

        @if (session('success'))
            <div role="status" class="rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-900 dark:bg-green-950 dark:text-green-200">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
                <ul class="list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @if ($actividades->isEmpty())
            <div class="rounded-2xl border border-dashed border-zinc-300 bg-white p-8 text-center dark:border-zinc-700 dark:bg-zinc-900">
                <h2 class="font-semibold text-zinc-900 dark:text-zinc-100">Aún no hay actividades para este periodo.</h2>
                <p class="mt-1 text-sm text-zinc-500">Crea al menos una actividad para registrar notas.</p>
                <flux:button class="mt-4" href="{{ route('profesor.cursos.actividades.index', ['curso' => $curso->id_curso, 'carga' => $carga->id_carga, 'periodo' => $periodo->id_periodo]) }}" variant="primary">Crear actividad</flux:button>
            </div>
        @elseif ($estudiantes->isEmpty())
            <div role="status" class="rounded-2xl border border-zinc-200 bg-white p-8 text-center text-sm text-zinc-600 dark:border-zinc-800 dark:bg-zinc-900 dark:text-zinc-300">No hay estudiantes activos matriculados en este curso.</div>
        @else
            <div class="rounded-xl border border-[#e6d6a8] bg-[#fffaf0] px-4 py-3 text-sm text-[#765b1a] dark:border-[#665322] dark:bg-[#2e2714] dark:text-[#f0d98b]">
                Porcentaje asignado: <strong>{{ number_format($porcentajeAsignado, 2) }}%</strong>.
                @if ($porcentajeAsignado < 100)
                    Faltan <strong>{{ number_format(100 - $porcentajeAsignado, 2) }}%</strong> por asignar.
                @endif
            </div>

            <form method="POST" action="{{ route('profesor.cursos.cargas.planilla.update', ['curso' => $curso->id_curso, 'carga' => $carga->id_carga]) }}" class="overflow-hidden rounded-2xl border border-[#d8dee8] bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                @csrf
                @method('PUT')
                <input type="hidden" name="periodo" value="{{ $periodo->id_periodo }}">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-max text-left text-sm">
                        <thead class="bg-zinc-50 text-xs font-semibold uppercase tracking-wide text-zinc-500 dark:bg-zinc-800/70">
                            <tr>
                                <th class="sticky left-0 z-20 min-w-56 bg-zinc-50 p-3 dark:bg-zinc-800">Estudiante</th>
                                @foreach ($actividades as $actividad)
                                    <th class="min-w-40 p-3">
                                        {{ $actividad->nombre }}
                                        <span class="mt-1 block font-normal normal-case">{{ number_format((float) $actividad->porcentaje, 2) }}% · {{ $actividad->indicador?->codigo_logro ?? 'Indicador' }}</span>
                                    </th>
                                @endforeach
                                @foreach ($actividades->groupBy('id_indicador') as $indicadorId => $actividadesIndicador)
                                    <th class="min-w-36 border-l border-zinc-200 p-3 dark:border-zinc-700">
                                        {{ $actividadesIndicador->first()->indicador?->codigo_logro ?? 'Indicador' }}
                                        <span class="mt-1 block font-normal normal-case">Nota calculada</span>
                                    </th>
                                @endforeach
                                <th class="min-w-40 border-l border-zinc-200 p-3 dark:border-zinc-700">Nota de asignatura</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            @foreach ($estudiantes as $estudiante)
                                @php($resumenEstudiante = $resumen[$estudiante->id_estudiante])
                                <tr>
                                    <th class="sticky left-0 z-10 bg-white p-3 font-semibold text-zinc-800 dark:bg-zinc-900 dark:text-zinc-100">
                                        {{ $estudiante->apellidos_estudiante }} {{ $estudiante->nombres_estudiante }}
                                    </th>
                                    @foreach ($actividades as $actividad)
                                        @php($notaExistente = $actividad->notas->firstWhere('id_estudiante', $estudiante->id_estudiante))
                                        <td class="p-2">
                                            <input
                                                type="number"
                                                name="notas[{{ $actividad->id_actividad }}][{{ $estudiante->id_estudiante }}]"
                                                min="{{ $notaMinima }}"
                                                max="{{ $notaMaxima }}"
                                                step="0.01"
                                                value="{{ old("notas.{$actividad->id_actividad}.{$estudiante->id_estudiante}", $notaExistente?->nota) }}"
                                                aria-label="Nota {{ $actividad->nombre }} de {{ $estudiante->nombres_estudiante }}"
                                                class="w-28 rounded-lg border border-zinc-300 bg-white px-2 py-2 text-sm text-zinc-900 focus:border-[#c49a35] focus:outline-none focus:ring-2 focus:ring-[#c49a35]/30 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"
                                            >
                                        </td>
                                    @endforeach
                                    @foreach ($actividades->groupBy('id_indicador') as $indicadorId => $actividadesIndicador)
                                        @php($notaIndicador = $resumenEstudiante['indicadores']->get($indicadorId))
                                        <td class="border-l border-zinc-100 p-3 text-center dark:border-zinc-800">
                                            {{ $notaIndicador && $notaIndicador['nota'] !== null ? number_format($notaIndicador['nota'], 1) : '—' }}
                                            @if ($notaIndicador && $notaIndicador['desempeno'])
                                                <span class="block text-xs text-zinc-500">{{ $notaIndicador['desempeno'] === 'Basico' ? 'Básico' : $notaIndicador['desempeno'] }}</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    @php($notaAsignatura = $resumenEstudiante['asignatura'])
                                    <td class="border-l border-zinc-100 p-3 text-center font-bold dark:border-zinc-800">
                                        {{ $notaAsignatura['nota'] !== null ? number_format($notaAsignatura['nota'], 1) : '—' }}
                                        @if ($notaAsignatura['desempeno'])
                                            <span class="block text-xs font-medium">{{ $notaAsignatura['desempeno'] === 'Basico' ? 'Básico' : $notaAsignatura['desempeno'] }}</span>
                                        @endif
                                        @if ($notaAsignatura['incompleto'])
                                            <span class="block text-xs font-normal text-amber-700 dark:text-amber-300">Incompleta · falta {{ number_format($notaAsignatura['porcentaje_faltante'], 2) }}%</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="flex flex-col gap-3 border-t border-zinc-100 p-4 dark:border-zinc-800 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-zinc-500">Deja una casilla vacía si no deseas cambiar esa nota. Solo se guardan las notas con valor.</p>
                    <flux:button type="submit" variant="primary">Guardar planilla</flux:button>
                </div>
            </form>
        @endif
    </div>
</x-layouts::app>
