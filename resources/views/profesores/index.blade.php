@extends('layouts.academico')

@section('content')
<div class="flex flex-col sm:flex-row justify-between items-center mb-6 gap-4">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Listado de Profesores</h2>
        <p class="text-sm text-gray-600">Administra los docentes de la institución.</p>
    </div>
    <a href="{{ route('profesores.create', ) }}" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2 px-4 rounded-lg shadow">
        + Registrar Profesor
    </a>
</div>

@include('components.search-filters', [
    'placeholder' => 'Nombre, documento o correo...',
    'filterLabel' => 'Estado',
    'filterOptions' => ['Activo' => 'Activo', 'Inactivo' => 'Inactivo', 'Licencia' => 'Licencia'],
])

<div class="bg-white rounded-lg shadow overflow-x-auto" role="region" aria-label="Listado de profesores; desliza horizontalmente para ver más columnas" tabindex="0">
    <p class="mb-2 px-4 pt-4 text-xs text-gray-500 lg:hidden">Desliza la tabla hacia los lados para ver todas las columnas.</p>
    <table class="w-full text-left border-collapse">
        <thead class="bg-gray-50 border-b">
            <tr>
                <th class="p-4 text-xs font-semibold text-gray-600 uppercase">Documento</th>
                <th class="p-4 text-xs font-semibold text-gray-600 uppercase">Nombre Completo</th>
                <th class="p-4 text-xs font-semibold text-gray-600 uppercase">Especialidad</th>
                <th class="p-4 text-xs font-semibold text-gray-600 uppercase">Teléfono</th>
                <th class="p-4 text-xs font-semibold text-gray-600 uppercase">Acciones</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 text-sm">
            @forelse($profesores as $profesor)
            <tr class="hover:bg-gray-50">
                <td class="p-4 font-medium text-gray-900">
                    <span class="text-xs font-bold text-gray-500 uppercase">{{ $profesor->tipo_documento }}:</span> 
                    {{ $profesor->documento_profesor }}
                </td>
                <td class="p-4">{{ $profesor->nombres_profesor }} {{ $profesor->apellidos_profesor }}</td>
                <td class="p-4">{{ $profesor->especialidad ?? 'General' }}</td>
                <td class="p-4">{{ $profesor->telefono_profesor ?? 'N/A' }}</td>
                <td class="p-4">
                    <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('profesores.show', [$profesor->id_profesor ?? $profesor->id]) }}" class="crud-action-button">Ver</a>
                    <a href="{{ route('profesores.edit', [$profesor->id_profesor ?? $profesor->id]) }}" class="crud-action-button">Editar</a>
                    <form action="{{ route('profesores.destroy', [$profesor->id_profesor ?? $profesor->id]) }}" method="POST" class="inline-flex" data-confirm-title="Eliminar docente" data-confirm-message="Se eliminará el registro de {{ $profesor->nombres_profesor }} {{ $profesor->apellidos_profesor }}. Esta acción no se puede deshacer." data-confirm-label="Eliminar" data-confirm-tone="danger">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="crud-action-button-danger">Eliminar</button>
                    </form>
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="p-6 text-center text-gray-500">No hay profesores registrados.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>
@if(method_exists($profesores, 'links'))
    <div class="mt-4">{{ $profesores->links() }}</div>
@endif
@endsection
