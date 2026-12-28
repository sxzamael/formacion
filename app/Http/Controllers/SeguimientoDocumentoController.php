<?php

namespace App\Http\Controllers;

use App\Models\Apariencia;
use App\Models\Seguimiento;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Formato lleno de una visita o reunión: la visita con la guía de observación oficial y las reuniones con su registro.
 * Se abre para imprimir o guardar como PDF desde el navegador; con ?word=1 se descarga en Word (HTML que Word abre y edita).
 * Las visitas y reuniones de otra zona no se encuentran: el modelo lleva el alcance por zona.
 */
class SeguimientoDocumentoController
{
    public function __invoke(Request $request, Seguimiento $seguimiento): View|StreamedResponse
    {
        Gate::authorize('view', $seguimiento);

        $seguimiento->load('figura', 'formador', 'zona', 'evento', 'temas');
        $word = $request->boolean('word');
        $vista = view($seguimiento->tipo === 'visita' ? 'guia-observacion' : 'registro-reunion', [
            's' => $seguimiento, 'estado' => config('sefe.estado'), 'institucion' => Apariencia::identidad()['institucion'], 'word' => $word,
        ]);

        if (! $word) {
            return $vista;
        }

        $html = $vista->render();

        return response()->streamDownload(fn () => print "\u{FEFF}".$html, $seguimiento->nombreDocumento(), ['Content-Type' => 'application/msword; charset=UTF-8']);
    }
}
