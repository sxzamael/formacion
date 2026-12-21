<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class ListaAsistenciaController
{
    public function __invoke(Evento $evento): View
    {
        Gate::authorize('view', $evento);

        return view('lista-asistencia', ['evento' => $evento->load('zona', 'formador.figura', 'figuras.rolOperativo')]);
    }
}
