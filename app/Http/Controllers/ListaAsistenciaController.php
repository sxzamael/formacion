<?php

namespace App\Http\Controllers;

use App\Enums\EstatusEvento;
use App\Models\Evento;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/** Lista de asistencia imprimible de un evento de la agenda, con las figuras invitadas. */
class ListaAsistenciaController
{
    public function __invoke(Evento $evento): View
    {
        Gate::authorize('view', $evento);

        // En un evento que aún no se realiza no se lista a quien ya causó baja; en uno pasado sí, porque es historial
        $porRealizar = $evento->estatus === EstatusEvento::Programado;

        return view('lista-asistencia', ['evento' => $evento->load(['zona', 'formador.figura', 'figuras' => fn ($q) => $q->when($porRealizar, fn ($f) => $f->where('activa', true))->with('rolOperativo')])]);
    }
}
