<x-layouts::app.sidebar title="Inicio">
    <flux:main>
        @php
            $rolActual = strtolower((string) auth()->user()?->effective_role);
            $sinPanel = ! in_array($rolActual, ['administrador', 'administrativo', 'profesor', 'estudiante'], true);
            $accesosPrincipales = [
                ['Estudiantes', 'Gestiona matriculas y datos personales.', 'estudiantes.index', 'academic-cap'],
                ['Profesores', 'Consulta el equipo docente.', 'profesores.index', 'user-group'],
            ];
            $accesosFrecuentes = [
                ['Crear estudiante', 'estudiantes.create', []],
                ['Registrar profesor', 'profesores.create', []],
            ];

            if ($rolActual === 'administrativo') {
                $accesosFrecuentes = [
                    ['Crear estudiante', 'administrativo.usuarios.create', ['role' => 'Estudiante']],
                    ['Registrar profesor', 'administrativo.usuarios.create', ['role' => 'Profesor']],
                ];
            } else {
                $accesosPrincipales[] = ['Cursos', 'Organiza grados y jornadas.', 'cursos.index', 'rectangle-stack'];
                $accesosPrincipales[] = ['Evaluacion', 'Periodos, escalas e indicadores.', 'periodos.index', 'chart-bar'];
                $accesosFrecuentes[] = ['Ver periodos', 'periodos.index', []];
            }
            if ($sinPanel) {
                $accesosPrincipales = [];
                $accesosFrecuentes = [];
            }
        @endphp
        <div class="inicio-page-content mx-auto w-full max-w-[min(100%-2rem,96rem)] space-y-8 px-2 sm:px-4 lg:px-6">
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#9a761f]">Institución Educativa Salvatore</p>
                    <flux:heading size="xl" class="mt-2">Resumen academico</flux:heading>
                    <flux:subheading class="mt-1">Consulta rapidamente el estado de tu comunidad escolar.</flux:subheading>
                </div>
                <div class="flex items-center gap-2 text-sm text-zinc-500"><span class="size-2 rounded-full bg-[#c49a35]"></span> Sistema activo</div>
            </div>

            @if ($sinPanel)
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-5 text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/30 dark:text-amber-100">
                    Tu cuenta no tiene permisos asignados, contacta al administrador.
                </div>
            @endif

            <section class="relative isolate min-h-64 w-full overflow-hidden rounded-xl border-t-4 border-t-[#d8b85c] bg-[#27313a] shadow-lg dark:bg-[#121212] sm:min-h-72">
                <img src="{{ asset('images/fondo.jpg') }}" alt="Campus de la Institución Educativa Salvatore" class="absolute inset-0 -z-20 size-full object-cover object-center opacity-75" />
                <div class="absolute inset-0 -z-10 bg-gradient-to-r from-[#172028]/95 via-[#27313a]/65 to-[#27313a]/15 dark:from-[#121212]/95 dark:via-[#121212]/75 dark:to-[#121212]/35"></div>
                <div class="flex min-h-64 w-full max-w-3xl flex-col justify-center p-6 text-white sm:min-h-72 sm:p-10">
                    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#e2c66f]">Comunidad educativa</p>
                    <h2 class="mt-3 text-2xl font-semibold tracking-tight sm:text-3xl">Un colegio organizado para aprender mejor.</h2>
                    <p class="mt-3 max-w-md text-sm leading-6 text-white/80">Encuentra en un solo lugar la información académica, los cursos y el seguimiento de tus estudiantes.</p>
                </div>
            </section>

                <div class="grid w-full gap-5 sm:grid-cols-2 xl:grid-cols-4">
                @foreach($accesosPrincipales as [$title, $description, $routeName, $icon])
                    @if(Route::has($routeName))
                        <a href="{{ route($routeName) }}" wire:navigate.hover class="group rounded-xl border border-[#d8dee8] border-t-2 border-t-[#d8b85c] bg-white p-6 shadow-md transition hover:-translate-y-0.5 hover:border-[#c49a35] hover:shadow-lg dark:border-zinc-800 dark:border-t-[#d8b85c] dark:bg-zinc-900">
                            <div class="flex items-center justify-between"><span class="flex size-10 items-center justify-center rounded-xl bg-[#eef1f5] text-[#27313a] dark:bg-[#39434b] dark:text-[#d8b85c]"><flux:icon :name="$icon" class="size-5" /></span><flux:icon name="arrow-up-right" class="size-4 text-zinc-400 transition group-hover:text-[#9a761f]" /></div>
                            <h2 class="mt-5 font-semibold text-zinc-900 dark:text-zinc-100">{{ $title }}</h2>
                            <p class="mt-1 text-sm leading-5 text-zinc-500 dark:text-zinc-400">{{ $description }}</p>
                        </a>
                    @endif
                @endforeach
            </div>

            <section>
                <div class="mb-4 flex items-end justify-between gap-4">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#9a761f]">Vida escolar</p>
                        <h2 class="mt-1 text-xl font-semibold text-[#27313a] dark:text-zinc-100">Aprender también es compartir</h2>
                    </div>
                    <span class="hidden text-sm text-zinc-500 sm:block">Un espacio para nuestra comunidad</span>
                </div>

                <div class="grid gap-4 md:grid-cols-3">
                    <article class="group overflow-hidden rounded-xl border border-[#d8dee8] border-t-2 border-t-[#d8b85c] bg-white shadow-md dark:border-zinc-800 dark:border-t-[#d8b85c] dark:bg-zinc-900">
                        <div class="relative h-44 overflow-hidden"><img src="{{ asset('images/ninos-aula.jpg') }}" alt="Niños aprendiendo en el aula" loading="lazy" decoding="async" class="size-full object-cover transition duration-500 group-hover:scale-105" /><div class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-black/45 to-transparent"></div></div>
                        <div class="p-4"><h3 class="font-semibold text-[#27313a] dark:text-zinc-100">Nuestra aula</h3><p class="mt-1 text-sm leading-5 text-zinc-500 dark:text-zinc-400">Un entorno preparado para descubrir y participar.</p></div>
                    </article>
                    <article class="group overflow-hidden rounded-xl border border-[#d8dee8] border-t-2 border-t-[#d8b85c] bg-white shadow-md dark:border-zinc-800 dark:border-t-[#d8b85c] dark:bg-zinc-900">
                        <div class="relative h-44 overflow-hidden"><img src="{{ asset('images/ninos-lectura.jpg') }}" alt="Niños compartiendo una lectura" loading="lazy" decoding="async" class="size-full object-cover transition duration-500 group-hover:scale-105" /><div class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-black/45 to-transparent"></div></div>
                        <div class="p-4"><h3 class="font-semibold text-[#27313a] dark:text-zinc-100">Lectura compartida</h3><p class="mt-1 text-sm leading-5 text-zinc-500 dark:text-zinc-400">Cada historia abre una nueva forma de aprender.</p></div>
                    </article>
                    <article class="group overflow-hidden rounded-xl border border-[#d8dee8] border-t-2 border-t-[#d8b85c] bg-white shadow-md dark:border-zinc-800 dark:border-t-[#d8b85c] dark:bg-zinc-900">
                        <div class="relative h-44 overflow-hidden"><img src="{{ asset('images/actividades-colegio.jpg') }}" alt="Niños realizando una actividad escolar" loading="lazy" decoding="async" class="size-full object-cover transition duration-500 group-hover:scale-105" /><div class="absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-black/45 to-transparent"></div></div>
                        <div class="p-4"><h3 class="font-semibold text-[#27313a] dark:text-zinc-100">Manos a la obra</h3><p class="mt-1 text-sm leading-5 text-zinc-500 dark:text-zinc-400">Explorar, crear y resolver juntos.</p></div>
                    </article>
                </div>
            </section>

            <section class="rounded-xl border border-[#dce8dc] border-t-4 border-t-[#d8b85c] bg-white p-6 shadow-md dark:border-zinc-800 dark:border-t-[#d8b85c] dark:bg-zinc-900">
                <div class="flex items-center justify-between"><div><h2 class="font-semibold">Accesos frecuentes</h2><p class="mt-1 text-sm text-zinc-500">Continúa con las tareas habituales de la institución.</p></div><span class="rounded-full bg-[#f8f1dc] px-3 py-1 text-xs font-medium text-[#8a681b]">Gestión escolar</span></div>
                <div class="mt-6 grid gap-3 sm:grid-cols-3">
                    @foreach($accesosFrecuentes as [$label, $routeName, $parameters])
                        @if(Route::has($routeName))<a href="{{ route($routeName, $parameters) }}" wire:navigate.hover class="flex items-center justify-between rounded-xl bg-[#f5f7fa] px-4 py-3 text-sm font-medium text-[#27313a] transition hover:bg-[#eef1f5] dark:bg-zinc-800 dark:text-[#d8b85c]"><span>{{ $label }}</span><flux:icon name="chevron-right" class="size-4" /></a>@endif
                    @endforeach
                </div>
            </section>
        </div>
    </flux:main>
</x-layouts::app>
