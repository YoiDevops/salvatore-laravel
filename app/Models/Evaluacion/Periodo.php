<?php

namespace App\Models\Evaluacion;

use Illuminate\Database\Eloquent\Model;

class Periodo extends Model
{
    protected $table = 'periodo';

    protected $primaryKey = 'id_periodo';

    public $incrementing = true;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = [
        'nombre_periodo',
        'porcentaje_periodo',
        'anio_lectivo',
        'fecha_inicio',
        'fecha_cierre',
    ];

    public function indicadoresLogro()
    {
        return $this->hasMany(IndicadorLogro::class, 'id_periodo', 'id_periodo');
    }

    protected function casts(): array
    {
        return [
            'anio_lectivo' => 'integer',
            'porcentaje_periodo' => 'decimal:2',
            'fecha_inicio' => 'date',
            'fecha_cierre' => 'date',
        ];
    }

    public function getAnioLectivoTextoAttribute(): string
    {
        return str_pad((string) $this->anio_lectivo, 4, '0', STR_PAD_LEFT);
    }
}
