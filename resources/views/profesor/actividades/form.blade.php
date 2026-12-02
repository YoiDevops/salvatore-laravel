<x-layouts::app :title="$actividad ? 'Editar actividad' : 'Crear actividad'">
    <div class="mx-auto max-w-3xl space-y-6">
        <a href="{{ route('profesor.cursos.actividades.index', ['curso' => $curso->id_curso, 'carga' => $carga->id_carga, 'periodo' => $periodo->id_periodo]) }}" wire:navigate class="inline-flex items-center gap-1 text-sm font-medium text-zinc-500 hover:text-[#9a761f]">
            <flux:icon name="arrow-left" class="size-4" /> Volver a actividades
        </a>

        <section class="rounded-2xl border border-[#d8dee8] bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-xs font-semibold uppercase tracking-[.18em] text-[#9a761f]">{{ $carga->asignatura?->nombre_asignatura }} · {{ $periodo->nombre_periodo }}</p>
            <flux:heading size="xl" class="mt-2">{{ $actividad ? 'Editar actividad' : 'Nueva actividad' }}</flux:heading>
        </section>

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950 dark:text-red-200">
                <ul class="list-disc space-y-1 pl-5">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        @if ($indicadores->isEmpty())
            <div role="status" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950 dark:text-amber-200">
                Aún no hay indicadores de logro para esta asignatura. Contacta al administrador.
            </div>
        @else
            <form
                method="POST"
                action="{{ $actividad
                    ? route('profesor.cursos.cargas.actividades.update', ['curso' => $curso->id_curso, 'carga' => $carga->id_carga, 'actividad' => $actividad->id_actividad])
                    : route('profesor.cursos.cargas.actividades.store', ['curso' => $curso->id_curso, 'carga' => $carga->id_carga]) }}"
                class="space-y-5 rounded-2xl border border-[#d8dee8] bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900"
            >
                @csrf
                @if ($actividad) @method('PUT') @endif
                <input type="hidden" name="periodo" value="{{ $periodo->id_periodo }}">

                <flux:input
                    name="nombre"
                    label="Nombre de la actividad"
                    placeholder="Ej. Quiz de fracciones"
                    :value="old('nombre', $actividad?->nombre)"
                    required
                    maxlength="160"
                />
                <div>
                    <label for="id_indicador" class="mb-1 block text-sm font-semibold text-zinc-800 dark:text-zinc-200">Indicador de logro</label>
                    <select id="id_indicador" name="id_indicador" required class="w-full rounded-xl border border-zinc-300 bg-white px-3 py-2.5 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100">
                        <option value="">Selecciona un indicador</option>
                        @foreach ($indicadores as $indicador)
                            <option value="{{ $indicador->id_indicador }}" @selected((string) old('id_indicador', $actividad?->id_indicador) === (string) $indicador->id_indicador)>
                                {{ $indicador->codigo_logro ? $indicador->codigo_logro.' — ' : '' }}{{ $indicador->descripcion_logro }}
                            </option>
                        @endforeach
                    </select>
                    @error('id_indicador')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input
                        name="porcentaje"
                        type="number"
                        label="Porcentaje de la actividad"
                        min="0.01"
                        max="100"
                        step="0.01"
                        :value="old('porcentaje', $actividad?->porcentaje)"
                        required
                    />
                    <flux:input
                        name="fecha"
                        type="date"
                        label="Fecha (opcional)"
                        :value="old('fecha', $actividad?->fecha?->format('Y-m-d'))"
                    />
                </div>
                <flux:textarea name="descripcion" label="Descripción (opcional)" rows="4">{{ old('descripcion', $actividad?->descripcion) }}</flux:textarea>

                <p class="rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200">
                    La suma de actividades de esta carga y periodo no puede superar el 100%. Puedes guardar una distribución menor; el sistema mostrará cuánto falta.
                </p>

                <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <flux:button variant="ghost" href="{{ route('profesor.cursos.actividades.index', ['curso' => $curso->id_curso, 'carga' => $carga->id_carga, 'periodo' => $periodo->id_periodo]) }}">Cancelar</flux:button>
                    <flux:button type="submit" variant="primary">{{ $actividad ? 'Guardar cambios' : 'Crear actividad' }}</flux:button>
                </div>
            </form>
        @endif
    </div>
</x-layouts::app>
