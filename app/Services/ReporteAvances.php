<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\Paef;
use App\Models\ReporteAvance;
use App\Models\TemaPaef;
use App\Support\Periodo;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Cifras del «Formato para modificar metas» de la Dirección Nacional.
 *
 * - Meta anual: la suma de las metas del Anexo 1 de cada tema (todos los renglones y trimestres).
 * - Logro al mes: participaciones acreditadas de enero al mes elegido, con la misma regla del avance.
 * - Meta modificada: la que propone la Dirección; si no ha escrito una, la mayor entre meta y logro.
 * - Incremento: (meta modificada − meta original) / meta original, por sección y en total.
 */
class ReporteAvances
{
    /** Secciones del formato, en orden, con su título oficial. */
    public const SECCIONES = [
        'nacional' => 'Metas nacionales', 'estatal' => 'Metas estatales', 'acompanamiento' => 'Acciones de acompañamiento', 'certificacion' => 'Certificación en estándares de competencia',
    ];

    public function __construct(private readonly Avance $avance) {}

    /**
     * @param  array<int|string, int|string|null>  $modificadas  [tema_id] => meta propuesta
     * @return array{secciones: list<array{clave: string, titulo: string, filas: list<array{tema: int, nombre: string, meta: int, logro: int, pct: float|null, modificada: int, meses: array<int, int>}>, meta: int, logro: int, modificada: int, incremento: float|null}>, meta: int, logro: int, modificada: int, incremento: float|null}
     */
    public function datos(Paef $paef, int $mes, array $modificadas = []): array
    {
        $metas = DB::table('paef_metas')->where('paef_id', $paef->id)->groupBy('tema_paef_id')->pluck(DB::raw('sum(meta) as n'), 'tema_paef_id');
        $logros = $this->avance->porTemaYMes($paef->ejercicio, $mes);
        $temas = TemaPaef::where('con_meta', true)->orderBy('orden')->get()->filter(fn (TemaPaef $t) => (int) ($metas[$t->id] ?? 0) > 0 || isset($logros[$t->id]));
        $secciones = [];
        foreach (self::SECCIONES as $clave => $titulo) {
            $filas = [];
            foreach ($temas->where('apartado', $clave) as $t) {
                $meta = (int) ($metas[$t->id] ?? 0);
                $porMes = array_replace(array_fill(1, $mes, 0), $logros[$t->id] ?? []);
                $logro = array_sum($porMes);
                $propuesta = $modificadas[$t->id] ?? null;
                $filas[] = ['tema' => $t->id, 'nombre' => (string) $t->nombre, 'meta' => $meta, 'logro' => $logro, 'pct' => Avance::porcentaje($logro, $meta),
                    'modificada' => is_numeric($propuesta) ? max(0, (int) $propuesta) : max($meta, $logro), 'meses' => $porMes];
            }
            if ($filas === []) {
                continue;
            }
            $suma = fn (string $k): int => (int) array_sum(array_column($filas, $k));
            $secciones[] = ['clave' => $clave, 'titulo' => $titulo, 'filas' => $filas, 'meta' => $suma('meta'), 'logro' => $suma('logro'), 'modificada' => $suma('modificada'),
                'incremento' => self::incremento($suma('meta'), $suma('modificada'))];
        }
        $total = fn (string $k): int => (int) array_sum(array_column($secciones, $k));

        return ['secciones' => $secciones, 'meta' => $total('meta'), 'logro' => $total('logro'), 'modificada' => $total('modificada'), 'incremento' => self::incremento($total('meta'), $total('modificada'))];
    }

    public static function incremento(int $original, int $modificada): ?float
    {
        return $original > 0 ? round(($modificada - $original) / $original * 100, 1) : null;
    }

    /**
     * Texto inicial de la justificación, a partir de las cifras; la Dirección lo completa con las causas.
     *
     * @param  array{secciones: list<array{clave: string, titulo: string, incremento: float|null}>}  $datos
     */
    public static function justificacionSugerida(array $datos, int $ejercicio): string
    {
        $partes = [];
        foreach ($datos['secciones'] as $s) {
            if ($s['incremento'] !== null && $s['incremento'] !== 0.0) {
                $partes[] = mb_strtolower($s['titulo']).' '.($s['incremento'] > 0 ? 'aumentan' : 'disminuyen').' '.number_format(abs($s['incremento']), 1).' %';
            }
        }

        return "Derivado del seguimiento y análisis de los avances del PAEF {$ejercicio}, se propone la modificación de las metas originalmente programadas"
            .($partes ? ': '.implode('; ', $partes).'.' : '.');
    }

    /** @return array<string, mixed> Lo que necesita la vista del documento (impresión y Word). */
    public function documento(ReporteAvance $reporte): array
    {
        $paef = $reporte->paef()->firstOrFail();

        return ['r' => $reporte, 'paef' => $paef, 'd' => $this->datos($paef, $reporte->mes, $reporte->metas_modificadas ?? []), 'meses' => Periodo::MESES, 'estado' => config('sefe.estado')];
    }

    /** Documento de Word (HTML que Word abre y permite editar), sin dependencias adicionales. */
    public function word(ReporteAvance $reporte): StreamedResponse
    {
        $nombre = sprintf('Reporte de avances PAEF %d - %s.doc', $reporte->paef()->value('ejercicio'), Periodo::MESES[$reporte->mes] ?? $reporte->mes);
        $html = view('reporte-avances', $this->documento($reporte) + ['word' => true])->render();
        Bitacora::registrar('descargo', "Descargó «{$nombre}»", $reporte);

        return response()->streamDownload(fn () => print "\u{FEFF}".$html, $nombre, ['Content-Type' => 'application/msword; charset=UTF-8']);
    }
}
