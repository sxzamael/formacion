<?php

namespace App\Http\Controllers;

use App\Models\ReporteAvance;
use App\Services\ReporteAvances;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Reporte de avances guardado, listo para imprimir o guardar como PDF desde el navegador. Solo para la Dirección. */
class ReporteAvancesController
{
    public function __invoke(Request $request, ReporteAvance $reporte, ReporteAvances $servicio): View
    {
        abort_unless((bool) $request->user()?->esDireccion(), 403);

        return view('reporte-avances', $servicio->documento($reporte));
    }
}
