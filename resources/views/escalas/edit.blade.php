@php
    $title    = 'Editar escala';
    $resource = 'escalas';
    $item     = $escala;
    $method   = 'PUT';
    $action   = route('escalas.update', $escala->getKey());

    $fields = [
        ['nombre_desempeno','Desempeño','select',true,['Superior'=>'Superior','Alto'=>'Alto','Basico'=>'Básico','Bajo'=>'Bajo']],
        ['nota_minima','Nota mínima','number',true,[], '0.1'],
        ['nota_maxima','Nota máxima','number',true,[], '0.1'],
        ['definicion_escala','Definición','textarea',false],
    ];
@endphp

@include('crud.form')
