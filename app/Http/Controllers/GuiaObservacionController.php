<?php

namespace App\Http\Controllers;

use App\Models\Seguimiento;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/** Guía de observación del círculo de estudio para imprimir y firmar: llena con una visita o en blanco para llevarla a campo. */
class GuiaObservacionController
{
    public function __invoke(?Seguimiento $seguimiento = null): View
    {
        if ($seguimiento) {
            Gate::authorize('view', $seguimiento);
            abort_unless($seguimiento->tipo === 'visita', 404);
        }

        return view('guia-observacion', ['s' => $seguimiento?->load('figura', 'formador'), 'estado' => config('sefe.estado')]);
    }
}
