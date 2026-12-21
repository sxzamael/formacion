<?php

namespace App\Services;

use App\Models\Curso;
use App\Models\Figura;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Matriz persona × curso en línea y mes: lo que antes se armaba con BUSCARV en el libro BD FORMACIÓN. */
class ControlFiguras
{
    /**
     * @param  Collection<int, Figura>  $figuras
     * @return array<string, array{cursos: array<int, string>, meses: array<int, int>}>
     */
    public function matriz(Collection $figuras, int $ejercicio): array
    {
        $salida = [];
        foreach ($figuras as $f) {
            $salida[$f->rfc] = ['cursos' => [], 'meses' => []];
        }
        foreach ($figuras->pluck('id', 'rfc')->chunk(500) as $bloque) {
            foreach (DB::table('constancias')->where('ejercicio', $ejercicio)->whereIn('figura_id', $bloque->values())->get(['figura_id', 'curso_id']) as $c) {
                $salida[$bloque->search($c->figura_id)]['cursos'][$c->curso_id] = 'constancia';
            }
            foreach (DB::table('raf_registros as r')->join('raf_eventos as e', 'e.id', '=', 'r.raf_evento_id')->where('e.ejercicio', $ejercicio)
                ->where('r.vigente', true)->where('r.status', 2)->where('r.aprobado', 1)->whereIn('r.rfc_participante', $bloque->keys()->map(fn ($k) => (string) $k))
                ->get(['r.rfc_participante as rfc', 'e.mes', 'e.curso_id']) as $r) {
                $salida[$r->rfc]['meses'][$r->mes] = ($salida[$r->rfc]['meses'][$r->mes] ?? 0) + 1;
                if ($r->curso_id) {
                    $salida[$r->rfc]['cursos'][$r->curso_id] = 'raf';
                }
            }
        }

        return $salida;
    }

    public function cursos(): Collection
    {
        return Curso::orderBy('orden')->get();
    }
}
