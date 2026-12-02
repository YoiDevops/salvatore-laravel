<?php

namespace App\Models\Evaluacion;

use App\Models\Estudiante\Estudiante;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotaActividad extends Model
{
    protected $table = 'nota_actividad';

    protected $primaryKey = 'id_nota_actividad';

    protected $fillable = [
        'id_actividad',
        'id_estudiante',
        'nota',
        'observacion',
    ];

    protected function casts(): array
    {
        return [
            'nota' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Actividad, $this> */
    public function actividad(): BelongsTo
    {
        return $this->belongsTo(Actividad::class, 'id_actividad', 'id_actividad');
    }

    /** @return BelongsTo<Estudiante, $this> */
    public function estudiante(): BelongsTo
    {
        return $this->belongsTo(Estudiante::class, 'id_estudiante', 'id_estudiante');
    }
}
