@extends('layouts.academico')

@section('content')
<div class="flex flex-col sm:flex-row justify-between items-center mb-6 gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Listado de Acudientes</h2>
        <p class="text-sm text-gray-600">Administra los acudientes y padres de familia registrados.</p>
    </div>
    <a href="{{ route('acudientes.create', ) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg shadow">
        + Registrar Acudiente
    </a>
</div>

@include('components.search-filters', [
    'placeholder' => 'Nombre, documento o correo...',
    'filterLabel' => 'Parentesco',
    'filterOptions' => $parentescos->mapWithKeys(fn ($parentesco) => [$parentesco => $parentesco])->all(),
])

<div class="bg-white rounded-lg shadow overflow-x-auto" role="region" aria-label="Listado de acudientes; desliza horizontalmente para ver más columnas" tabindex="0">
    <p class="mb-2 px-4 pt-4 text-xs text-gray-500 lg:hidden">Desliza la tabla hacia los lados para ver todas las columnas.</p>
    <table class="w-full text-left border-collapse">
        <thead class="bg-gray-50 border-b">
            <tr>
                <th class="p-4 text-xs font-semibold text-gray-600 uppercase">Documento</th>
                <th class="p-4 text-xs font-semibold text-gray-600 uppercase">Nombre Completo</th>
                <th class="p-4 text-xs font-semibold text-gray-600 uppercase">Teléfono</th>
                <th class="p-4 text-xs font-semibold text-gray-600 uppercase">Parentesco</th>
                <th class="p-4 text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 text-sm">
            @forelse($acudientes as $acudiente)
            <tr class="hover:bg-gray-50">
                <td class="p-4 font-medium text-gray-900">
                    <span class="text-xs font-bold text-gray-500 uppercase">{{ $acudiente->tipo_documento }}:</span> 
                    {{ $acudiente->documento_identidad }}
                </td>
                <td class="p-4">{{ $acudiente->nombres_acudiente }} {{ $acudiente->apellidos_acudiente }}</td>
                <td class="p-4">{{ $acudiente->telefono_acudiente ?? 'N/A' }}</td>
                <td class="p-4">{{ $acudiente->parentesco_estudiante ?? 'N/A' }}</td>
                <td class="p-4">
                    <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('acudientes.show', [$acudiente->id_acudiente ?? $acudiente->id]) }}" class="crud-action-button">Ver</a>
                    <a href="{{ route('acudientes.edit', [$acudiente->id_acudiente ?? $acudiente->id]) }}" class="crud-action-button">Editar</a>
                    <form action="{{ route('acudientes.destroy', [$acudiente->id_acudiente ?? $acudiente->id]) }}" method="POST" class="inline-flex" data-confirm-title="Eliminar acudiente" data-confirm-message="Se eliminará el registro de {{ $acudiente->nombres_acudiente }} {{ $acudiente->apellidos_acudiente }}. Esta acción no se puede deshacer." data-confirm-label="Eliminar" data-confirm-tone="danger">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="crud-action-button-danger">Eliminar</button>
                    </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="p-6 text-center text-gray-500">No hay acudientes registrados.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@if(method_exists($acudientes, 'links'))
    <div class="mt-4">{{ $acudientes->links() }}</div>
@endif
@endsection
