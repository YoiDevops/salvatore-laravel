@php
    $title    = 'Nuevo rol';
    $resource = 'roles';
    $item     = null;
    $method   = null;
    $action   = route('roles.store');

    $fields = [
        ['nombre_rol','Nombre del rol','select',true,[
            'Administrador'=>'Administrador','Profesor'=>'Profesor','Estudiante'=>'Estudiante',
            'Administrativo'=>'Administrativo','Invitado'=>'Invitado',
        ]],
    ];
@endphp

<p class="mx-auto mb-4 max-w-3xl text-sm text-zinc-600">Los roles personalizados no tienen panel ni permisos.</p>

@include('crud.form')
