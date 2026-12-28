<?php

namespace App\Services;

use App\Models\Bitacora;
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
        return $this->reglaPara($nombre, $tipoEvento)?->tema_paef_id;
    }

    /** La primera regla activa, por prioridad, que reconoce el nombre (y el tipo, si la regla lo pide). */
    public function reglaPara(string $nombre, ?string $tipoEvento = null): ?ReglaClasificacion
    {
        $this->reglas ??= ReglaClasificacion::where('activa', true)->orderBy('prioridad')->get();
        $nombre = Texto::normalizar($nombre);

        return $this->reglas->first(fn (ReglaClasificacion $regla): bool => self::coincide($regla->patron, $regla->tipo_evento, $nombre, $tipoEvento));
    }

    /** $nombre ya normalizado: mayúsculas, sin acentos y con la puntuación cambiada por espacios. */
    public static function coincide(string $patron, ?string $tipoRegla, string $nombre, ?string $tipoEvento): bool
    {
        if ($tipoRegla && Texto::normalizar($tipoRegla) !== Texto::normalizar($tipoEvento)) {
            return false;
        }

        return @preg_match('/'.str_replace('/', '\/', $patron).'/', $nombre) === 1;
    }

    /**
     * Nombres de eventos ya importados que reconocería un patrón, para ver el efecto de una regla antes de guardarla.
     *
     * @return array{total: int, ejemplos: list<string>}
     */
    public function coincidencias(string $patron, ?string $tipoRegla = null): array
    {
        if (trim($patron) === '' || @preg_match('/'.str_replace('/', '\/', $patron).'/', '') === false) {
            return ['total' => 0, 'ejemplos' => []];
        }
        $nombres = RafEvento::query()->distinct()->get(['nombre', 'tipo_evento'])
            ->filter(fn (RafEvento $e): bool => self::coincide($patron, $tipoRegla, Texto::normalizar($e->nombre), $e->tipo_evento))
            ->pluck('nombre')->unique()->values();

        return ['total' => $nombres->count(), 'ejemplos' => array_values($nombres->take(5)->map(fn (mixed $n): string => (string) $n)->all())];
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
        Bitacora::sinRegistro(fn () => RafEvento::query()->eachById(function (RafEvento $evento) use (&$cambios): void {
            if (! $evento->tema_manual) {
                $evento->tema_paef_id = $this->temaPara($evento->nombre, $evento->tipo_evento);
            }
            $evento->curso_id = $this->cursoPara($evento);
            if ($evento->isDirty()) {
                $evento->save();
                $cambios++;
            }
        }));
        Bitacora::registrar('edito', 'Volvió a aplicar las reglas de clasificación', cambios: ['eventos_cambiados' => $cambios]);

        return $cambios;
    }
}
