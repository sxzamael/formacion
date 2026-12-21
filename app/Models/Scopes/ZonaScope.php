<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Coordinadores y formadores solo ven registros de su coordinación de zona.
 * Se aplica en el modelo (no en cada pantalla) para que también cubra buscadores,
 * listas desplegables y exportaciones.
 */
class ZonaScope implements Scope
{
    public function __construct(private readonly bool $incluirEstatales = false) {}

    public function apply(Builder $builder, Model $model): void
    {
        $usuario = auth()->user();

        if (! $usuario || $usuario->esDireccion()) {
            return;
        }

        $zonas = $usuario->coordinacion_zona_id === null ? [] : [$usuario->coordinacion_zona_id];
        if ($this->incluirEstatales && $zonas !== []) {
            $zonas[] = 0;
        }

        $builder->whereIn($model->qualifyColumn('coordinacion_zona_id'), $zonas);
    }
}
