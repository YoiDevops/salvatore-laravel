<?php

namespace App\Services\Evaluacion;

use App\Models\Evaluacion\EscalaValoracion;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class EscalaService
{
    /** Una cifra decimal; number_format aplica redondeo de mitad hacia arriba. */
    public const DECIMALES = 1;

    private ?Collection $escalas = null;

    public function clasificar(float $nota): EscalaValoracion
    {
        if (! is_finite($nota)) {
            throw new InvalidArgumentException('La nota debe ser un número finito.');
        }

        $notaRedondeada = (float) number_format($nota, self::DECIMALES, '.', '');
        $escala = $this->escalas()
            ->sortByDesc('nota_minima')
            ->first(fn (EscalaValoracion $escala): bool =>
                $notaRedondeada >= (float) $escala->nota_minima
                && $notaRedondeada <= (float) $escala->nota_maxima
            );

        if (! $escala) {
            throw new InvalidArgumentException('La nota no pertenece a ningún rango de la escala configurada.');
        }

        return $escala;
    }

    /**
     * @return array{minima: float|null, maxima: float|null}
     */
    public function limites(): array
    {
        $escalas = $this->escalas();

        return [
            'minima' => $escalas->min(fn (EscalaValoracion $escala): float => (float) $escala->nota_minima),
            'maxima' => $escalas->max(fn (EscalaValoracion $escala): float => (float) $escala->nota_maxima),
        ];
    }

    /** @return Collection<int, EscalaValoracion> */
    public function rangos(): Collection
    {
        return $this->escalas()
            ->unique('nombre_desempeno')
            ->values();
    }

    private function escalas(): EloquentCollection
    {
        return $this->escalas ??= EscalaValoracion::query()
            ->orderBy('nota_minima')
            ->get();
    }
}
