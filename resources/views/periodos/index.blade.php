@extends('layouts.academico')

@section('content')
<div class="flex flex-col sm:flex-row justify-between items-center mb-6 gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Periodos Académicos</h2>
        <p class="text-sm text-gray-600">Gestión de lapsos o lapsos evaluativos (ej: Primer Periodo, Q1).</p>
    </div>
    <a href="{{ route('periodos.create', ) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg shadow">
        + Registrar Periodo
    </a>
</div>

@include('components.search-filters', ['placeholder' => 'Nombre o año lectivo...'])

<div class="bg-white rounded-lg shadow overflow-x-auto" role="region" aria-label="Listado de periodos; desliza horizontalmente para ver más columnas" tabindex="0">
    <p class="mb-2 px-4 pt-4 text-xs text-gray-500 lg:hidden">Desliza la tabla hacia los lados para ver todas las columnas.</p>
    <table class="w-full text-left border-collapse">
        <thead class="bg-gray-50 border-b">
            <tr>
                <th class="p-4 text-xs font-semibold text-gray-600 uppercase">Nombre del Periodo</th>
                <th class="p-4 text-xs font-semibold text-gray-600 uppercase">Porcentaje</th>
                <th class="p-4 text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 text-sm">
            @forelse($periodos as $periodo)
            <tr class="hover:bg-gray-50">
                <td class="p-4 font-bold text-gray-800">{{ $periodo->nombre_periodo }}</td>
                <td class="p-4 font-semibold text-indigo-600">{{ $periodo->porcentaje_periodo ?? 25 }}%</td>
                <td class="p-4">
                    <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('periodos.edit', [$periodo->id_periodo ?? $periodo->id]) }}" class="crud-action-button">Editar</a>
                    <form action="{{ route('periodos.destroy', [$periodo->id_periodo ?? $periodo->id]) }}" method="POST" class="inline-flex" data-confirm-title="Eliminar periodo" data-confirm-message="Se eliminará el periodo académico {{ $periodo->nombre_periodo }}. Esta acción no se puede deshacer." data-confirm-label="Eliminar" data-confirm-tone="danger">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="crud-action-button-danger">Eliminar</button>
                    </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="3" class="p-6 text-center text-gray-500">No hay periodos registrados.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@if(method_exists($periodos, 'links'))
    <div class="mt-4">{{ $periodos->links() }}</div>
@endif
@endsection
