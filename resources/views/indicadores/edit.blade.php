@php
    $listaAsignaturas = $asignaturas->pluck('nombre_asignatura', 'id_asignatura');
    $listaPeriodos    = $periodos->pluck('nombre_periodo', 'id_periodo');
    $title    = 'Editar indicador';
    $resource = 'indicadores';
    $item     = $indicador;
    $method   = 'PUT';
    $action   = route('indicadores.update', $indicador->getKey());

    $fields = [
        ['id_asignatura','Asignatura','select',true,$listaAsignaturas],
        ['id_periodo','Periodo','select',true,$listaPeriodos],
        ['codigo_logro','Código','text',false],
        ['descripcion_logro','Descripción','textarea',true],
        ['tipo_logro','Tipo','select',false,['Cognitivo'=>'Cognitivo','Procedimental'=>'Procedimental','Actitudinal'=>'Actitudinal']],
    ];
@endphp

@include('crud.form')
