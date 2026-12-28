<?php

namespace App\Services;

use App\Models\Anotacion;
use App\Models\Bitacora;
use App\Models\Constancia;
use App\Models\CoordinacionZona;
use App\Models\Curso;
use App\Models\Figura;
use App\Models\FiguraPaef;
use App\Models\RafEvento;
use App\Models\RafRegistro;
use App\Models\RolOperativo;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Figuras del padrón que no han participado en formación desde una fecha, con sus datos de contacto
 * y su historial de todos los años, para darles seguimiento sin repetirles cursos que ya acreditaron.
 *
 * Participación = registro acreditado del RAF (vigente, evento cerrado y aprobado) o constancia de una jornada en línea.
 * Las constancias sin fecha cuentan en su ejercicio.
 */
class FigurasSinParticipacion
{
    /** Opciones del filtro de historial. */
    public const HISTORIAL = ['nunca' => 'Nunca ha participado', 'previa' => 'Ya participó en otros años'];

    /** @return Builder<Figura> Padrón visible para el usuario con lo necesario para el historial, sin consultas por renglón. */
    public function consulta(): Builder
    {
        return Figura::query()->with([
            'zona', 'rolOperativo.figuraPaef', 'formador',
            'participaciones' => fn ($q) => $q->select('raf_registros.id', 'raf_registros.rfc_participante', 'raf_registros.raf_evento_id', 'raf_registros.fecha_fin')->with('evento:id,curso_id', 'evento.curso:id,nombre'),
            'constancias' => fn ($q) => $q->with('curso:id,nombre'),
            'anotaciones' => fn ($q) => $q->where('tipo', 'no_participo')->latest('id'),
        ])->withMax('participaciones as ultima_raf', 'fecha_fin');
    }

    /**
     * Quita a quien tuvo cualquier participación desde la fecha.
     *
     * @param  Builder<Figura>  $query
     */
    public static function sinParticipacionDesde(Builder $query, CarbonInterface $desde): void
    {
        $fecha = $desde->format('Y-m-d');
        $query->whereDoesntHave('participaciones', fn ($p) => $p->where('raf_registros.fecha_fin', '>=', $fecha))
            ->whereDoesntHave('constancias', fn ($c) => $c->where(fn ($w) => $w->where('fecha', '>=', $fecha)->orWhere(fn ($x) => $x->whereNull('fecha')->where('ejercicio', '>=', $desde->year))));
    }

    /**
     * @param  Builder<Figura>  $query
     */
    public static function conHistorial(Builder $query, string $historial): void
    {
        match ($historial) {
            'nunca' => $query->whereDoesntHave('participaciones')->whereDoesntHave('constancias'),
            'previa' => $query->where(fn ($q) => $q->whereHas('participaciones')->orWhereHas('constancias')),
            default => null,
        };
    }

    /**
     * Historial de la figura en todos los años: última participación, años con formación y cursos acreditados.
     *
     * @return array{ultima: string|null, anios: list<int>, cursos: list<string>, participaciones: int, motivo: string|null}
     */
    public static function historial(Figura $figura): array
    {
        /** @var Collection<int, RafRegistro> $raf */
        $raf = $figura->participaciones;
        /** @var Collection<int, Constancia> $constancias */
        $constancias = $figura->constancias;
        $fechas = $raf->map(fn (RafRegistro $r) => $r->fecha_fin?->format('Y-m-d'))
            ->merge($constancias->map(fn (Constancia $c) => $c->fecha?->format('Y-m-d') ?? ($c->ejercicio ? "{$c->ejercicio}-12-31" : null)))->filter();
        $anios = array_values(array_unique(array_map(fn (string $f): int => (int) substr($f, 0, 4), $fechas->all())));
        sort($anios);
        $nombres = [];
        foreach ($raf as $r) {
            $curso = $r->evento instanceof RafEvento ? $r->evento->curso : null;
            $nombres[] = $curso instanceof Curso ? $curso->nombre : null;
        }
        foreach ($constancias as $c) {
            $nombres[] = $c->curso instanceof Curso ? $c->curso->nombre : null;
        }
        $cursos = array_values(array_unique(array_filter($nombres, 'is_string')));
        sort($cursos);
        /** @var Anotacion|null $anotacion */
        $anotacion = $figura->anotaciones->first();

        return [
            'ultima' => $fechas->max(), 'anios' => $anios, 'cursos' => $cursos, 'participaciones' => $raf->count() + $constancias->count(),
            'motivo' => $anotacion ? (Anotacion::MOTIVOS[$anotacion->motivo] ?? null) : null,
        ];
    }

    /** @param  iterable<Figura>  $figuras */
    public function descargar(iterable $figuras, string $titulo): StreamedResponse
    {
        $filas = [[$titulo], [], ['Nombre', 'RFC', 'Zona', 'Rol PAEF', 'Teléfono', 'Correo', 'Municipio', 'Localidad', 'Última formación', 'Años con formación', 'Cursos ya acreditados', 'Motivo anotado', 'Formador']];
        foreach ($figuras as $f) {
            $h = self::historial($f);
            $renglon = $f->rolOperativo instanceof RolOperativo ? $f->rolOperativo->figuraPaef : null;
            $filas[] = [$f->nombre_completo, $f->rfc, $f->zona instanceof CoordinacionZona ? $f->zona->nombre : null, $renglon instanceof FiguraPaef ? $renglon->nombre : null, $f->telefono, $f->email, $f->municipio, $f->localidad,
                $h['ultima'] ? date('d/m/Y', (int) strtotime($h['ultima'])) : 'Nunca', implode(', ', $h['anios']), implode('; ', $h['cursos']), $h['motivo'],
                $f->formador instanceof User ? $f->formador->name : null];
        }
        $libro = new Spreadsheet;
        $hoja = $libro->getActiveSheet()->setTitle('Sin participación');
        $hoja->fromArray($filas, null, 'A1', true);
        $hoja->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $hoja->getStyle('A3:M3')->getFont()->setBold(true);
        $hoja->freezePane('B4');
        $hoja->setAutoFilter('A3:M'.max(3, count($filas)));
        foreach (range('A', 'M') as $columna) {
            $hoja->getColumnDimension($columna)->setAutoSize(true);
        }
        $nombre = 'Figuras sin participación '.now()->format('Y-m-d').'.xlsx';
        Bitacora::registrar('descargo', "Descargó «{$nombre}»", cambios: ['figuras' => count($filas) - 3]);

        return response()->streamDownload(fn () => (new Xlsx($libro))->save('php://output'), $nombre);
    }
}
