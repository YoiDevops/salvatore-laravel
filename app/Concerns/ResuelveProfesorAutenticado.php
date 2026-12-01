<?php

namespace App\Concerns;

use App\Models\Profesor\Profesor;
use Illuminate\Support\Facades\Auth;

trait ResuelveProfesorAutenticado
{
    protected function profesorAutenticado(): Profesor
    {
        $profesor = Auth::user()?->profesor;

        abort_if(
            $profesor === null,
            403,
            'Tu cuenta de profesor no tiene una ficha vinculada. Contacta al administrador.',
        );

        return $profesor;
    }
}
