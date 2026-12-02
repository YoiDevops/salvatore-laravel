@extends('layouts.academico')

@section('content')
<div class="flex flex-col sm:flex-row justify-between items-center mb-6 gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Grados Académicos</h2>
        <p class="text-sm text-gray-600">Configuración de niveles lectivos o grados.</p>
    </div>
    <a href="{{ route('grados.create', ) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg shadow">
        + Registrar Grado
    </a>
</div>

@include('components.search-filters', [
    'placeholder' => 'Nombre del grado...',
    'filterFields' => [['name' => 'filter', 'label' => 'Cursos asociados', 'options' => ['con_cursos' => 'Con cursos', 'sin_cursos' => 'Sin cursos']]],
])

<div class="bg-white rounded-lg shadow overflow-x-auto" role="region" aria-label="Listado de grados; desliza horizontalmente para ver más columnas" tabindex="0">
    <p class="mb-2 px-4 pt-4 text-xs text-gray-500 lg:hidden">Desliza la tabla hacia los lados para ver todas las columnas.</p>
    <table class="w-full text-left border-collapse">
        <thead class="bg-gray-50 border-b">
            <tr>
                <th class="p-4 text-xs font-semibold text-gray-600 uppercase">Nombre del Grado</th>
                <th class="p-4 text-xs font-semibold text-gray-600 uppercase">Nivel Educativo</th>
                <th class="p-4 text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 text-sm">
            @forelse($grados as $grado)
            <tr class="hover:bg-gray-50">
                <td class="p-4 font-bold text-gray-800">{{ $grado->nombre_grado }}</td>
                <td class="p-4">{{ $grado->nivel_educativo ?? 'General' }}</td>
                <td class="p-4">
                    <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('grados.edit', [$grado->id_grado ?? $grado->id]) }}" class="crud-action-button">Editar</a>
                    <form action="{{ route('grados.destroy', [$grado->id_grado ?? $grado->id]) }}" method="POST" class="inline-flex" data-confirm-title="Eliminar grado" data-confirm-message="Se eliminará el grado {{ $grado->nombre_grado }}. Esta acción no se puede deshacer." data-confirm-label="Eliminar" data-confirm-tone="danger">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="crud-action-button-danger">Eliminar</button>
                    </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="3" class="p-6 text-center text-gray-500">No hay grados registrados.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@if(method_exists($grados, 'links'))
    <div class="mt-4">{{ $grados->links() }}</div>
@endif
@endsection
