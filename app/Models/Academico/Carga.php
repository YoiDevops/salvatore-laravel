<?php

namespace App\Models\Academico;

use App\Models\Evaluacion\Actividad;
use App\Models\Profesor\Profesor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Carga extends Model
{
    protected $table = 'carga_academica';

    protected $primaryKey = 'id_carga';

    public $timestamps = false;

    protected $fillable = [
        'id_curso',
        'id_asignatura',
        'id_profesor',
        'intensidad_horaria',
    ];

    public function curso(): BelongsTo
    {
        return $this->belongsTo(Curso::class, 'id_curso', 'id_curso');
    }

    public function asignatura(): BelongsTo
    {
        return $this->belongsTo(Asignatura::class, 'id_asignatura', 'id_asignatura');
    }

    public function profesor(): BelongsTo
    {
        return $this->belongsTo(Profesor::class, 'id_profesor', 'id_profesor');
    }

    /** @return HasMany<Actividad, $this> */
    public function actividades(): HasMany
    {
        return $this->hasMany(Actividad::class, 'id_carga', 'id_carga');
    }
}
