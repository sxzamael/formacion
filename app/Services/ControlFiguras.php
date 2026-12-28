<?php

namespace App\Services;

use App\Models\Curso;
use App\Models\Figura;
use Illuminate\Contracts\Database\Query\Builder as Consulta;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Matriz persona × curso en línea y mes: lo que antes se armaba con BUSCARV en el libro BD FORMACIÓN.
 *
 * Separa dos tipos de participación acreditada en el RAF: los **cursos en línea** (eventos ligados a un curso del
 * catálogo «Cursos en línea») y las **formaciones** (todo lo demás: talleres, cursos presenciales, reuniones y visitas).
 */
class ControlFiguras
{
    /**
     * @param  Collection<int, Figura>  $figuras
     * @return array<string, array{cursos: array<int, string>, meses: array<int, array{linea: int, formacion: int}>, total_linea: int, total_formacion: int}>
     */
    public function matriz(Collection $figuras, int $ejercicio): array
    {
        /** @var array<string, array<int, string>> $cursos */
        $cursos = [];
        /** @var array<string, array<int, array{linea: int, formacion: int}>> $meses */
        $meses = [];
        $formaciones = [];
        foreach ($figuras->pluck('id', 'rfc')->chunk(500) as $bloque) {
            foreach (DB::table('constancias')->where('ejercicio', $ejercicio)->whereIn('figura_id', $bloque->values())->get(['figura_id', 'curso_id']) as $c) {
                $cursos[(string) $bloque->search($c->figura_id)][(int) $c->curso_id] = 'constancia';
            }
            foreach ($this->participaciones($ejercicio, $bloque->keys()->map(fn ($k) => (string) $k)->values()->all())->get(['r.rfc_participante as rfc', 'e.mes', 'e.curso_id']) as $r) {
                $rfc = (string) $r->rfc;
                $mes = (int) $r->mes;
                $meses[$rfc][$mes] ??= ['linea' => 0, 'formacion' => 0];
                if ($r->curso_id) {
                    $meses[$rfc][$mes]['linea']++;
                    $cursos[$rfc][(int) $r->curso_id] = 'raf';
                } else {
                    $meses[$rfc][$mes]['formacion']++;
                    $formaciones[$rfc] = ($formaciones[$rfc] ?? 0) + 1;
                }
            }
        }

        $salida = [];
        foreach ($figuras as $f) {
            // Cursos en línea distintos, registrados en el RAF o solo con constancia
            $salida[$f->rfc] = ['cursos' => $cursos[$f->rfc] ?? [], 'meses' => $meses[$f->rfc] ?? [], 'total_linea' => count($cursos[$f->rfc] ?? []), 'total_formacion' => $formaciones[$f->rfc] ?? 0];
        }

        return $salida;
    }

    /**
     * Participaciones acreditadas de todas las figuras que pasan el filtro, por mes y tipo.
     *
     * @param  Consulta|array<int, string>  $rfcs  consulta que devuelve la columna rfc, o la lista de RFC
     * @return array<int, array{linea: int, formacion: int}>
     */
    public function totalesPorMes(int $ejercicio, Consulta|array $rfcs): array
    {
        $meses = array_fill_keys(range(1, 12), ['linea' => 0, 'formacion' => 0]);
        foreach ($this->participaciones($ejercicio, $rfcs)->selectRaw('e.mes, e.curso_id is not null as en_linea, count(*) as n')->groupBy('e.mes', 'en_linea')->get() as $r) {
            if (isset($meses[(int) $r->mes])) {
                $meses[(int) $r->mes][$r->en_linea ? 'linea' : 'formacion'] += (int) $r->n;
            }
        }

        return $meses;
    }

    public function cursos(): Collection
    {
        return Curso::orderBy('orden')->get();
    }

    /** @param  Consulta|array<int, string>  $rfcs */
    private function participaciones(int $ejercicio, Consulta|array $rfcs): Builder
    {
        return DB::table('raf_registros as r')->join('raf_eventos as e', 'e.id', '=', 'r.raf_evento_id')->where('e.ejercicio', $ejercicio)
            ->where('r.vigente', true)->where('r.status', 2)->where('r.aprobado', 1)->whereIn('r.rfc_participante', $rfcs);
    }
}
