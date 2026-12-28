<?php

namespace App\Policies;

use App\Models\Evento;
use App\Models\User;

/** Agenda: Dirección todo; los demás ven lo de su zona y Oficinas Estatales. El formador modifica solo lo suyo; la coordinación, lo de su zona. */
class EventoPolicy
{
    public function viewAny(User $u): bool
    {
        return true;
    }

    public function view(User $u, Evento $r): bool
    {
        return $u->esDireccion() || ($u->coordinacion_zona_id !== null && in_array($r->coordinacion_zona_id, [0, $u->coordinacion_zona_id], true));
    }

    public function create(User $u): bool
    {
        return $u->esDireccion() || $u->coordinacion_zona_id !== null;
    }

    /** El formador solo modifica lo suyo; el coordinador, lo de su zona. */
    public function update(User $u, Evento $r): bool
    {
        return $u->esDireccion()
            || ($u->coordinacion_zona_id !== null && $r->coordinacion_zona_id === $u->coordinacion_zona_id && ($u->esCoordinador() || $r->formador_id === $u->id));
    }

    public function delete(User $u, Evento $r): bool
    {
        return $this->update($u, $r) && $r->clave_raf === null;
    }

    public function deleteAny(User $u): bool
    {
        return false;
    }
}
