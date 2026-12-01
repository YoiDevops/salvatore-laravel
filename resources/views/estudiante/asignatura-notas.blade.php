<x-layouts::app title="Notas de {{ $asignatura->nombre_asignatura }}">
    @include('estudiante.headbar-estudiante')

    <style>
        html:has(.student-notes-board) body,
        html:has(.student-notes-board) .institution-app-content,
        html:has(.student-notes-board) .institution-app-content > .min-w-0.flex-1 > [data-flux-main] {
            background: #fffdf7 !important;
            color: #3e2f55 !important;
        }

        html:has(.student-notes-board) .student-headbar {
            position: sticky !important;
            top: 0 !important;
            z-index: 50;
            width: 100%;
            max-width: 100%;
            margin-top: 0 !important;
            border: 0;
            background: #f3edff;
            box-shadow: none;
        }

        html:has(.student-notes-board) .institution-app-content > .min-w-0.flex-1 > [data-flux-main] {
            width: 100%;
            margin: 0 !important;
            padding: 0 !important;
            overflow: visible;
        }

        .student-notes-board {
            min-height: 100%;
            overflow-x: clip;
            background: #fffdf7;
            color: #3e2f55;
            font-family: 'Nunito', 'Comic Sans MS', ui-rounded, system-ui, sans-serif;
        }

        .student-notes-content {
            display: flex;
            width: 100%;
            max-width: 82rem;
            flex-direction: column;
            gap: 1.5rem;
            margin-inline: auto;
            padding: 2rem clamp(1rem, 4vw, 4rem);
        }

        .student-notes-panel {
            border: 1px solid #e8d6a8;
            border-top: 4px solid #d8b85c;
            border-radius: 1rem 2.75rem;
            background: #fffdf7;
            box-shadow: 5px 5px 0 rgba(95, 72, 139, .12);
        }

        .student-notes-item {
            border: 1px solid #eadff8;
            border-radius: 1rem 1.5rem;
            background: #fffaf0;
        }
    </style>

    <main class="student-notes-board">
        <div class="student-notes-content">
            <a href="{{ route('estudiante.dashboard') }}" wire:navigate class="inline-flex min-h-11 w-fit items-center gap-2 rounded-xl border border-[#d7c7f0] bg-white px-4 py-2 text-sm font-black text-[#503477] transition hover:bg-[#f3edff] focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-[#a98ce3]/40">
                <flux:icon name="arrow-left" class="size-4" />
                Volver a mis materias
            </a>

            <header class="student-notes-panel bg-gradient-to-br from-[#f3edff] to-[#fffdf7] p-6 sm:p-8">
                <p class="text-xs font-black uppercase tracking-[.18em] text-[#7959aa]">Mi rincón escolar · ficha de notas</p>
                <h1 class="mt-3 text-3xl font-black text-[#3e2f55] sm:text-4xl">{{ $asignatura->nombre_asignatura }}</h1>
                @if ($asignatura->area?->nombre_area)
                    <p class="mt-2 font-bold text-[#69518f]">Área: {{ $asignatura->area->nombre_area }}</p>
                @endif
                <p class="mt-4 inline-flex rounded-full bg-white/80 px-3 py-1.5 text-sm font-black text-[#503477]">
                    {{ $calificacionesPorPeriodo->flatten(1)->count() }} notas registradas
                </p>
            </header>

            @if (! $estudiante)
                <section class="student-notes-panel p-6 text-center sm:p-8" role="status">
                    <span class="text-4xl" aria-hidden="true">🧩</span>
                    <h2 class="mt-3 text-xl font-black text-[#3e2f55]">Aún falta vincular tu ficha</h2>
                    <p class="mt-2 font-semibold text-[#69518f]">La institución debe asociar tu cuenta con un registro de estudiante para consultar tus notas.</p>
                </section>
            @elseif ($calificacionesPorPeriodo->isEmpty())
                <section class="student-notes-panel p-6 text-center sm:p-8" role="status">
                    <span class="text-4xl" aria-hidden="true">📘</span>
                    <h2 class="mt-3 text-xl font-black text-[#3e2f55]">Todavía no hay notas</h2>
                    <p class="mt-2 font-semibold text-[#69518f]">Cuando tu docente registre notas para esta materia, aparecerán aquí organizadas por período.</p>
                </section>
            @else
                @foreach ($calificacionesPorPeriodo as $calificacionesDelPeriodo)
                    @php($periodo = $calificacionesDelPeriodo->first()->indicador?->periodo)
                    <section class="student-notes-panel p-5 sm:p-7" aria-labelledby="periodo-{{ $periodo?->id_periodo ?? 'sin-periodo' }}">
                        <div class="mb-5 flex flex-wrap items-end justify-between gap-3 border-b-2 border-dashed border-[#d7c7f0] pb-4">
                            <div>
                                <p class="text-xs font-black uppercase tracking-[.16em] text-[#7959aa]">Mis resultados</p>
                                <h2 id="periodo-{{ $periodo?->id_periodo ?? 'sin-periodo' }}" class="mt-1 text-2xl font-black text-[#3e2f55]">
                                    {{ $periodo?->nombre_periodo ?? 'Período sin registrar' }}
                                </h2>
                            </div>
                            @if ($periodo?->anio_lectivo)
                                <span class="rounded-full bg-[#f3edff] px-3 py-1 text-sm font-black text-[#503477]">{{ $periodo->anio_lectivo }}</span>
                            @endif
                        </div>

                        <div class="space-y-3">
                            @foreach ($calificacionesDelPeriodo as $calificacion)
                                <article class="student-notes-item grid gap-3 p-4 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-center sm:p-5">
                                    <div class="min-w-0">
                                        <h3 class="font-black text-[#3e2f55]">{{ $calificacion->indicador?->descripcion_logro ?? 'Indicador sin descripción' }}</h3>
                                        <p class="mt-1 text-sm font-semibold text-[#69518f]">
                                            @if ($calificacion->indicador?->codigo_logro)
                                                {{ $calificacion->indicador->codigo_logro }} ·
                                            @endif
                                            {{ $calificacion->indicador?->tipo_logro ?? 'Indicador de logro' }}
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                                        <span class="rounded-xl bg-[#e9defb] px-3 py-2 text-lg font-black text-[#503477]">
                                            {{ number_format((float) $calificacion->nota, 2) }}
                                        </span>
                                        <span class="rounded-full bg-white px-3 py-2 text-xs font-black text-[#614900]">
                                            {{ $calificacion->escalaValoracion?->nombre_desempeno === 'Basico' ? 'Básico' : ($calificacion->escalaValoracion?->nombre_desempeno ?? 'Desempeño sin registrar') }}
                                        </span>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            @endif
        </div>
    </main>
</x-layouts::app>
