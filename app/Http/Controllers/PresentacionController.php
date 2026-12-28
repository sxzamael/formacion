<?php

namespace App\Http\Controllers;

use App\Models\CoordinacionZona;
use App\Models\FechaClave;
use App\Models\Paef;
use App\Models\Seguimiento;
use App\Models\TemaPaef;
use App\Services\Avance;
use App\Services\Guia;
use App\Support\Periodo;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Balance mensual en láminas, para proyectar en la reunión o guardar como PDF desde el navegador. */
class PresentacionController
{
    public function __invoke(Request $r, Avance $avance, Guia $guia): View
    {
        $paef = Paef::vigente() ?? abort(404);
        $corte = $avance->corte($paef->ejercicio);
        $mes = max(1, min(12, $r->integer('mes', $corte?->mes ?? (int) now()->month)));
        $siguiente = Carbon::create($paef->ejercicio, $mes, 1)->addMonth();
        $yo = $r->user();
        // Dirección ve las cinco zonas y oficinas estatales; los demás, su propia guía
        $zonas = CoordinacionZona::orderBy('id')->get()->filter(fn ($z) => $yo->esDireccion() ? $z->id > 0 : $z->id === $yo->coordinacion_zona_id);
        $trimSig = $siguiente->year === $paef->ejercicio ? $siguiente->quarter : 4;

        return view('presentacion', [
            'paef' => $paef, 'mes' => $mes, 'meses' => Periodo::MESES, 'siguiente' => $siguiente, 'apartados' => TemaPaef::APARTADOS,
            'b' => $yo->esDireccion() ? $avance->balance($paef, $mes) : Avance::balanceDeZona($avance->balance($paef, $mes), $yo->coordinacion_zona_id ?? -1),
            'ind' => $avance->indicadores($paef, $yo->esDireccion() ? null : ($yo->coordinacion_zona_id ?? -1), range(1, (int) ceil($mes / 3))),
            'formadores' => $avance->formadores($paef->ejercicio, $yo->esDireccion() ? null : ($yo->coordinacion_zona_id ?? -1))->where('es_formador', true)->where('baja', false), 'trimSig' => $trimSig,
            'guias' => $zonas->map(fn ($z) => ['zona' => $z, 'filas' => array_slice(array_filter($guia->paraZona($paef, $z->id, $trimSig), fn ($f) => $f['pendiente'] > 0), 0, 6)])->values(),
            'fechas' => FechaClave::whereBetween('inicio', [$siguiente->copy()->startOfMonth()->subDays(3)->format('Y-m-d'), $siguiente->copy()->endOfMonth()->format('Y-m-d 23:59:59')])->orderBy('inicio')->get(),
            'necesidades' => Seguimiento::with('temas')->whereYear('fecha', $paef->ejercicio)->whereMonth('fecha', $mes)->get()->flatMap->temas->countBy('nombre_corto')->sortDesc()->take(8),
            'hallazgos' => Seguimiento::with('zona')->whereYear('fecha', $paef->ejercicio)->whereMonth('fecha', $mes)->whereNotNull('dificultades')->latest('fecha')->limit(6)->get(),
        ]);
    }
}
