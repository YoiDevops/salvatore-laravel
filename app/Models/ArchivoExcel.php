<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArchivoExcel extends Model
{
    protected $table = 'archivos_excel';

    protected $primaryKey = 'id_archivo_excel';

    protected $guarded = [];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_users');
    }
}
