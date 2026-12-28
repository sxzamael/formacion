<?php

namespace App\Services;

use App\Models\Constancia;
use App\Models\Curso;
use App\Models\Figura;
use App\Models\RafEvento;
use App\Models\RafRegistro;
use App\Models\Seguimiento;
use App\Models\User;

/**
 * Cursos en línea y visitas de una figura, juntando lo capturado en SEFE con lo que reportó el RAF.
 * La ficha de la figura ya está autorizada; aquí solo se lee lo de esa figura (por id o por su RFC).
 */
class HistorialFigura
{
    /**
     * Un renglón por curso y ejercicio: la constancia importada y su registro en el RAF, si existen.
     *
     * @return array<string, array{curso: string, ejercicio: int|null, fecha: string|null, constancia: string|null, raf: string|null, clave: string|null, origen: list<string>}>
     */
    public static function cursosEnLinea(Figura $figura): array
    {
        $filas = [];
        foreach (Constancia::with('curso')->where('figura_id', $figura->id)->get() as $c) {
            $filas["{$c->curso_id}-{$c->ejercicio}"] = [
                'curso' => $c->curso instanceof Curso ? $c->curso->nombre : 'Curso en línea', 'ejercicio' => $c->ejercicio,
                'fecha' => $c->fecha?->format('Y-m-d'), 'constancia' => $c->situacion ?: 'Con constancia', 'raf' => null, 'clave' => null, 'origen' => ['Constancia'],
            ];
        }

        $registros = RafRegistro::query()->where('vigente', true)->where('rfc_participante', $figura->rfc)
            ->whereHas('evento', fn ($e) => $e->whereNotNull('curso_id'))->with('evento.curso')->orderBy('fecha_fin')->get();
        foreach ($registros as $r) {
            $evento = $r->evento;
            if (! $evento instanceof RafEvento) {
                continue;
            }
            $llave = "{$evento->curso_id}-{$evento->ejercicio}";
            $fila = $filas[$llave] ?? ['curso' => $evento->curso instanceof Curso ? $evento->curso->nombre : $r->nombre_evento, 'ejercicio' => $evento->ejercicio,
                'fecha' => null, 'constancia' => null, 'raf' => null, 'clave' => null, 'origen' => []];
            $fila['fecha'] ??= $r->fecha_fin?->format('Y-m-d');
            $fila['raf'] = self::estatusRaf($r);
            $fila['clave'] = $r->clave_evento;
            $fila['origen'] = array_values(array_unique([...$fila['origen'], 'RAF']));
            $filas[$llave] = $fila;
        }

        uasort($filas, fn (array $a, array $b) => [$b['ejercicio'], $b['fecha']] <=> [$a['ejercicio'], $a['fecha']]);

        return $filas;
    }

    /**
     * Visitas de SEFE a la figura, visitas que el RAF reporta que recibió y visitas que ella realizó como responsable.
     *
     * @return array<string, array{fecha: string|null, tipo: string, detalle: string, quien: string|null, origen: string, clave: string|null, seguimiento_id: int|null}>
     */
    public static function visitas(Figura $figura): array
    {
        $filas = [];
        foreach (Seguimiento::withoutGlobalScopes()->with('formador')->where('figura_id', $figura->id)->where('tipo', 'visita')->get() as $s) {
            $filas["s{$s->id}"] = ['fecha' => $s->fecha->format('Y-m-d'), 'tipo' => 'Recibió visita', 'detalle' => $s->lugar ?: 'Visita de seguimiento',
                'quien' => $s->formador instanceof User ? $s->formador->name : null, 'origen' => 'SEFE', 'clave' => null, 'seguimiento_id' => $s->id];
        }

        $esVisita = fn ($e) => $e->whereHas('tema', fn ($t) => $t->where('accion', 'visita'));
        foreach (RafRegistro::query()->where('vigente', true)->where('rfc_participante', $figura->rfc)->whereHas('evento', $esVisita)->with('evento')->get() as $r) {
            $evento = $r->evento;
            $filas["r{$r->id}"] = ['fecha' => $r->fecha_fin?->format('Y-m-d'), 'tipo' => 'Recibió visita', 'detalle' => mb_strtoupper((string) $r->nombre_evento).' · '.self::estatusRaf($r),
                'quien' => $evento instanceof RafEvento ? $evento->nombre_formador : null, 'origen' => 'RAF', 'clave' => $r->clave_evento, 'seguimiento_id' => null];
        }

        if ($figura->rfc) {
            foreach (RafEvento::query()->where('rfc_formador', $figura->rfc)->where($esVisita)->withCount(['registros' => fn ($q) => $q->where('vigente', true)])->get() as $e) {
                $filas["e{$e->id}"] = ['fecha' => $e->fecha_fin?->format('Y-m-d'), 'tipo' => 'Realizó la visita', 'detalle' => mb_strtoupper((string) $e->nombre)." · {$e->registros_count} visitadas",
                    'quien' => $figura->nombre_completo, 'origen' => 'RAF', 'clave' => $e->clave, 'seguimiento_id' => null];
            }
        }

        uasort($filas, fn (array $a, array $b) => $b['fecha'] <=> $a['fecha']);

        return $filas;
    }

    private static function estatusRaf(RafRegistro $r): string
    {
        return match (true) {
            (int) $r->status !== 2 => 'Evento sin cerrar',
            (int) $r->aprobado === 1 => 'Acreditado',
            default => 'No aprobado',
        };
    }
}
