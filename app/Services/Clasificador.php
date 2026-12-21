<?php

namespace App\Services;

use App\Models\Curso;
use App\Models\RafEvento;
use App\Models\ReglaClasificacion;
use App\Support\Texto;
use Illuminate\Support\Collection;

/** Asigna a cada evento RAF la columna del PAEF que le corresponde, a partir de su nombre. */
class Clasificador
{
    private ?Collection $reglas = null;

    private ?array $temasCurso = null;

    public function temaPara(string $nombre, ?string $tipoEvento = null): ?int
    {
        $this->reglas ??= ReglaClasificacion::where('activa', true)->orderBy('prioridad')->get();
        $nombre = Texto::normalizar($nombre);
        $tipoEvento = Texto::normalizar($tipoEvento);

        foreach ($this->reglas as $regla) {
            if ($regla->tipo_evento && Texto::normalizar($regla->tipo_evento) !== $tipoEvento) {
                continue;
            }
            if (@preg_match('/'.str_replace('/', '\/', $regla->patron).'/', $nombre) === 1) {
                return $regla->tema_paef_id;
            }
        }

        return null;
    }

    /** Curso en línea específico, solo para los temas nacionales que se imparten como curso. */
    public function cursoPara(RafEvento $evento): ?int
    {
        $this->temasCurso ??= Curso::pluck('tema_paef_id')->unique()->map(fn ($v) => (int) $v)->all();

        return in_array((int) $evento->tema_paef_id, $this->temasCurso, true) ? Curso::reconocer($evento->nombre)?->id : null;
    }

    /** Vuelve a clasificar todo, sin tocar lo que una persona corrigió a mano. */
    public function reclasificar(): int
    {
        $this->reglas = $this->temasCurso = null;
        $cambios = 0;
        RafEvento::query()->eachById(function (RafEvento $evento) use (&$cambios): void {
            if (! $evento->tema_manual) {
                $evento->tema_paef_id = $this->temaPara($evento->nombre, $evento->tipo_evento);
            }
            $evento->curso_id = $this->cursoPara($evento);
            if ($evento->isDirty()) {
                $evento->save();
                $cambios++;
            }
        });

        return $cambios;
    }
}
