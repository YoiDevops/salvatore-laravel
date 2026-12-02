<p class="mb-4 text-sm text-zinc-600">Los roles personalizados no tienen panel ni permisos.</p>
@php($title='Roles') @php($resource='roles') @php($items=$roles) @php($columns=[['nombre_rol','Nombre']]) @include('crud.index')
