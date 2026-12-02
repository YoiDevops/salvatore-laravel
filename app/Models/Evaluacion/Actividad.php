<?php

namespace App\Models\Evaluacion;

use App\Models\Academico\Carga;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Actividad extends Model
{
    protected $table = 'actividad';

    protected $primaryKey = 'id_actividad';

    protected $fillable = [
        'id_carga',
        'id_periodo',
        'id_indicador',
        'nombre',
        'descripcion',
        'fecha',
        'porcentaje',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'porcentaje' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Carga, $this> */
    public function carga(): BelongsTo
    {
        return $this->belongsTo(Carga::class, 'id_carga', 'id_carga');
    }

    /** @return BelongsTo<Periodo, $this> */
    public function periodo(): BelongsTo
    {
        return $this->belongsTo(Periodo::class, 'id_periodo', 'id_periodo');
    }

    /** @return BelongsTo<IndicadorLogro, $this> */
    public function indicador(): BelongsTo
    {
        return $this->belongsTo(IndicadorLogro::class, 'id_indicador', 'id_indicador');
    }

    /** @return HasMany<NotaActividad, $this> */
    public function notas(): HasMany
    {
        return $this->hasMany(NotaActividad::class, 'id_actividad', 'id_actividad');
    }
}
