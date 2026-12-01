<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class Auditoria extends Model
{
    protected $table = 'auditoria';

    protected $primaryKey = 'id_auditoria';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['detalle' => 'array'];
    }

    public static function registrar(string $accion, string $entidad, ?int $idEntidad = null, array $detalle = []): self
    {
        return static::create([
            'id_usuario' => Auth::id(),
            'accion' => $accion,
            'entidad' => $entidad,
            'id_entidad' => $idEntidad,
            'detalle' => empty($detalle) ? null : $detalle,
            'ip' => Request::ip(),
        ]);
    }
}
