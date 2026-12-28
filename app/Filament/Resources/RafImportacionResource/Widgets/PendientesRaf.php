<?php

namespace App\Filament\Resources\RafImportacionResource\Widgets;

use App\Filament\Resources\RafEventoResource;
use App\Filament\Resources\RolOperativoResource;
use App\Models\AvisoOculto;
use App\Models\Bitacora;
use App\Models\RafEvento;
use App\Models\RafRegistro;
use App\Models\RolOperativo;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Lo que hoy impide que el RAF cuente para las metas, calculado en vivo: los avisos de cada
 * importación son una foto de ese momento y no reflejan lo que ya se corrigió.
 *
 * Lo heredado del RAF que ya no se va a corregir se puede ocultar ({@see AvisoOculto}): el aviso
 * deja de mostrar esos eventos y solo vuelve a aparecer si llegan otros nuevos.
 */
class PendientesRaf extends Widget
{
    protected string $view = 'filament.widgets.pendientes-raf';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->esDireccion() ?? false;
    }

    /**
     * Lo que marca cada aviso, sin quitar todavía lo oculto.
     *
     * @return array<string, Builder<covariant Model>>
     */
    private static function consultas(): array
    {
        return [
            'roles' => RolOperativo::query()->whereNull('figura_paef_id'),
            'sin_tema' => RafEvento::query()->sinTema(),
            'sin_cerrar' => RafEvento::query()->sinCerrar(),
            'sin_lista' => RafEvento::query()->cerradosSinLista(),
            'otro_anio' => RafEvento::query()->fechaDeOtroAnio(),
        ];
    }

    /**
     * Lo que marca el aviso y nadie ha ocultado: lo mismo que se cuenta en el Tablero.
     *
     * @return Builder<covariant Model>
     */
    public static function vigentes(string $aviso): Builder
    {
        return AvisoOculto::sinOcultos(self::consultas()[$aviso], $aviso);
    }

    public function ocultar(string $aviso): void
    {
        abort_unless(self::canView() && isset(AvisoOculto::AVISOS[$aviso]), 403);

        $cuantos = AvisoOculto::ocultar($aviso, self::consultas()[$aviso]);
        Bitacora::registrar('aviso', 'Ocultó '.number_format($cuantos).' en «'.AvisoOculto::AVISOS[$aviso].'» de Pendientes del RAF');
        Notification::make()->success()->title('Aviso oculto')->body('Solo volverá a aparecer si llegan eventos nuevos en esta situación.')->send();
    }

    public function mostrar(string $aviso): void
    {
        abort_unless(self::canView() && isset(AvisoOculto::AVISOS[$aviso]), 403);

        $cuantos = AvisoOculto::mostrar($aviso);
        Bitacora::registrar('aviso', 'Volvió a mostrar '.number_format($cuantos).' en «'.AvisoOculto::AVISOS[$aviso].'» de Pendientes del RAF');
    }

    /**
     * @return array{pendientes: list<array{aviso: string, titulo: string, detalle: string, cantidad: int, ocultos: int, ejemplos: string, aqui: bool, url: string, boton: string}>, ocultos: list<array{aviso: string, titulo: string, cantidad: int}>}
     */
    protected function getViewData(): array
    {
        $muestra = fn (Collection $valores, int $total) => $valores->take(5)->implode(', ').($total > 5 ? '…' : '');
        $eventos = fn (string $filtro) => RafEventoResource::getUrl('index', ['filters' => [$filtro => ['isActive' => true]]]);
        $claves = fn (Builder $q) => $muestra($q->clone()->orderBy('fecha_fin')->limit(5)->pluck('clave'), $q->count());
        $participaciones = fn (Builder $q) => RafRegistro::whereIn('raf_evento_id', $q->clone()->select('raf_eventos.id'))->where('vigente', true)->where('rfc_participante', '<>', '')->count();
        $roles = self::vigentes('roles')->orderBy('nombre')->pluck('nombre');

        $pendientes = [
            [
                'aviso' => 'roles',
                'detalle' => 'Quien tiene estos roles no cuenta para ninguna meta. Al asignarlo se recalcula todo lo ya importado.',
                'cantidad' => $roles->count(), 'ejemplos' => $muestra($roles, $roles->count()), 'aqui' => true,
                'url' => RolOperativoResource::getUrl('index', ['filters' => ['sin_renglon' => ['isActive' => true]]]), 'boton' => 'Asignar renglón',
            ],
            [
                'aviso' => 'sin_tema',
                'detalle' => 'No cuentan para ninguna acción. Asígnalo con «Cambiar tema» o agrega una regla de clasificación.',
                'aqui' => true, 'url' => $eventos('sin_tema'), 'boton' => 'Asignar tema',
            ],
            [
                'aviso' => 'sin_cerrar',
                'detalle' => 'Sus '.number_format($participaciones(self::vigentes('sin_cerrar'))).' participaciones no cuentan hasta que la zona los cierre en el RAF y se vuelva a importar el reporte.',
                'aqui' => false, 'url' => $eventos('sin_cerrar'), 'boton' => 'Ver quién debe cerrarlos',
            ],
            [
                'aviso' => 'sin_lista',
                'detalle' => 'El RAF los da por cerrados pero sin lista: no suman a ninguna meta. Hay que capturar la lista en el RAF.',
                'aqui' => false, 'url' => $eventos('sin_lista'), 'boton' => 'Ver eventos',
            ],
            [
                'aviso' => 'otro_anio',
                'detalle' => 'Suele ser un error de captura. Corrígela en el RAF; mientras tanto el evento cuenta en el trimestre de su fecha de término.',
                'aqui' => false, 'url' => $eventos('otro_anio'), 'boton' => 'Ver eventos',
            ],
        ];

        $todos = array_map(function (array $p) use ($claves): array {
            $vigentes = self::vigentes($p['aviso']);
            $p += ['cantidad' => $vigentes->count(), 'ejemplos' => $p['aviso'] === 'roles' ? '' : $claves($vigentes)];

            return ['titulo' => AvisoOculto::AVISOS[$p['aviso']], 'ocultos' => self::consultas()[$p['aviso']]->count() - $p['cantidad']] + $p;
        }, $pendientes);

        return [
            'pendientes' => array_values(array_filter($todos, fn (array $p) => $p['cantidad'] > 0)),
            'ocultos' => array_values(array_map(fn (array $p) => ['aviso' => $p['aviso'], 'titulo' => $p['titulo'], 'cantidad' => $p['ocultos']], array_filter($todos, fn (array $p) => $p['ocultos'] > 0))),
        ];
    }
}
