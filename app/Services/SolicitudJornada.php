<?php

namespace App\Services;

use App\Models\Bitacora;
use App\Models\CoordinacionZona;
use App\Models\Jornada;
use App\Models\JornadaInscripcion;
use App\Models\JornadaSolicitud;
use App\Models\RolOperativo;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Archivo de inscripciones para la Dirección Nacional, con las columnas base; DSE las pasa al formato vigente.
 * Cada solicitud lleva solo lo que no se ha enviado, y el 2.º curso solo de quien ya tiene solicitado el 1.º.
 */
class SolicitudJornada
{
    public const COLUMNAS = ['Estado', 'RFC', 'Nombre(s)', 'Apellido(s)', 'Rol', 'Curso', 'Correo electrónico', 'Coordinación de zona', 'Persona tutora'];

    /** @return Builder<JornadaInscripcion> */
    public function pendientes(Jornada $jornada, int $orden): Builder
    {
        return $jornada->inscripciones()->getQuery()->where('orden', $orden)->whereNull('jornada_solicitud_id')
            ->when($orden > 1, fn (Builder $q) => $q->whereExists(fn ($e) => $e->from('jornada_inscripciones as previa')
                ->whereColumn('previa.jornada_id', 'jornada_inscripciones.jornada_id')->whereColumn('previa.figura_id', 'jornada_inscripciones.figura_id')
                ->where('previa.orden', $orden - 1)->whereNotNull('previa.jornada_solicitud_id')));
    }

    /** Marca como enviadas las pendientes del curso indicado; null si no hay ninguna. */
    public function generar(Jornada $jornada, int $orden, ?User $quien = null): ?JornadaSolicitud
    {
        return DB::transaction(function () use ($jornada, $orden, $quien): ?JornadaSolicitud {
            $ids = $this->pendientes($jornada, $orden)->lockForUpdate()->pluck('id');
            if ($ids->isEmpty()) {
                return null;
            }
            $solicitud = $jornada->solicitudes()->create(['orden' => $orden, 'user_id' => $quien?->id, 'registros' => $ids->count()]);
            JornadaInscripcion::whereIn('id', $ids)->update(['jornada_solicitud_id' => $solicitud->id]);

            return $solicitud;
        });
    }

    public function libro(JornadaSolicitud $solicitud): Spreadsheet
    {
        $filas = $solicitud->inscripciones()->with(['curso', 'figura'])->get()
            ->sortBy(fn (JornadaInscripcion $i) => [$i->figura->coordinacion_zona_id, $i->figura->nombre_completo])->values();
        $nombres = [
            'estado' => (string) config('sefe.estado'),
            'zonas' => CoordinacionZona::pluck('nombre', 'id'),
            'roles' => RolOperativo::pluck('nombre', 'id'),
            'personas' => User::whereIn('id', $filas->pluck('figura.formador_id')->filter())->pluck('name', 'id'),
        ];

        $libro = new Spreadsheet;
        $hoja = $libro->getActiveSheet()->setTitle('Inscripciones');
        $hoja->fromArray(self::COLUMNAS);
        $hoja->fromArray($filas->map(fn (JornadaInscripcion $i): array => $this->fila($i, $nombres))->all(), null, 'A2', true);
        $hoja->getStyle('A1:I1')->getFont()->setBold(true);
        foreach (range('A', 'I') as $col) {
            $hoja->getColumnDimension($col)->setAutoSize(true);
        }

        return $libro;
    }

    /**
     * @param  array{estado: string, zonas: Collection<int|string, mixed>, roles: Collection<int|string, mixed>, personas: Collection<int|string, mixed>}  $nombres
     * @return list<mixed>
     */
    private function fila(JornadaInscripcion $inscripcion, array $nombres): array
    {
        $figura = $inscripcion->figura;

        return [
            $nombres['estado'], $figura->rfc, $figura->nombre ?? $figura->nombre_completo, trim($figura->paterno.' '.$figura->materno) ?: null,
            $nombres['roles']->get($figura->rol_operativo_id), $inscripcion->curso->nombre, $inscripcion->correo ?? $figura->email,
            $nombres['zonas']->get($figura->coordinacion_zona_id), $nombres['personas']->get($figura->formador_id),
        ];
    }

    public function descargar(JornadaSolicitud $solicitud): StreamedResponse
    {
        $nombre = sprintf('%d.a Jornada %d - %d.º curso - solicitud %d.xlsx', $solicitud->jornada->numero, $solicitud->jornada->ejercicio, $solicitud->orden, $solicitud->id);

        Bitacora::registrar('descargo', "Descargó «{$nombre}»");

        return response()->streamDownload(fn () => (new Xlsx($this->libro($solicitud)))->save('php://output'), $nombre);
    }
}
