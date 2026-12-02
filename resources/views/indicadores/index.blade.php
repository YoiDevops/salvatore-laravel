@php
    $title    = 'Indicadores de logro';
    $resource = 'indicadores';
    $items    = $indicadores;
    $columns  = [
        ['codigo_logro','Código'],
        ['asignatura.nombre_asignatura','Asignatura'],
        ['periodo.nombre_periodo','Periodo'],
        ['descripcion_logro','Descripción'],
    ];
    $filterFields = [
        ['name' => 'periodo', 'label' => 'Periodo', 'options' => $periodos->pluck('nombre_periodo', 'id_periodo')->all()],
    ];
@endphp

@include('crud.index')
