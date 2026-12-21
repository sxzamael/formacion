<?php

namespace App\Services;

use App\Enums\EstatusEvento;
use App\Models\CoordinacionZona;
use App\Models\Evento;
use App\Models\Figura;
use App\Models\RafEvento;
use App\Models\RafImportacion;
use App\Models\RafRegistro;
use App\Models\RolOperativo;
use App\Support\Texto;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Carga incremental del reporte RAF. Llave: ClaveEvento + RfcParticipante.
 * - Lo que no existe se agrega; lo que ya existe no se duplica.
 * - Si el RAF modificó un registro (p. ej. pasó de programado a cerrado) se actualiza y se guarda el cambio.
 * - Un archivo más viejo que lo ya cargado no regresa el dato: manda la columna fmodifica.
 */
class ImportadorRaf
{
    /** encabezado del reporte (normalizado) => [columna, tipo] */
    private const COLUMNAS = [
        'EVENTOANNIO' => ['evento_annio', 'n'], 'ICVEIE' => ['icveie', 'n'], 'IE' => ['ie', 't'], 'ICVECZ' => ['icvecz', 'n'], 'CZ' => ['cz', 't'],
        'ICVEMR' => ['icvemr', 'n'], 'MR' => ['mr', 't'], 'CLASIFICACION' => ['clasificacion', 't'], 'CLAVEEVENTO' => ['clave_evento', 't'],
        'FORMACION' => ['formacion', 't'], 'DIRIGIDO' => ['dirigido', 't'], 'PROYECTO' => ['proyecto', 't'], 'FIGURADIRIGIDO' => ['figura_dirigido', 't'],
        'NIVELATENCION' => ['nivel_atencion', 't'], 'NOMBRE DEL EVENTO' => ['nombre_evento', 't'], 'ETAPA' => ['etapa', 't'], 'MODALIDAD' => ['modalidad', 't'],
        'TEMATICA' => ['tematica', 't'], 'REGISTRADOSTPS' => ['registrado_stps', 't'], 'FAC ORIGEN' => ['fac_origen', 't'], 'ROLFACILITADOR' => ['rol_facilitador', 't'],
        'CRFC' => ['crfc', 'r'], 'PATERNOFIGURA' => ['paterno_figura', 't'], 'MATERNOFIGURA' => ['materno_figura', 't'], 'NOMBREFIGURA' => ['nombre_figura', 't'],
        'TIPOEVENTO' => ['tipo_evento', 't'], 'FECHAREGISTRO' => ['fecha_registro', 'h'], 'FECHAINICIO' => ['fecha_inicio', 'd'], 'FECHAFIN' => ['fecha_fin', 'd'],
        'LUGAREVENTO' => ['lugar_evento', 't'], 'DURACION' => ['duracion', 'n'], 'MONTO' => ['monto', 'm'], 'PARTICIPANTES' => ['participantes', 'n'],
        'SESIONES' => ['sesiones', 'n'], 'OBSERVACIONES' => ['observaciones', 'x'], 'STATUS' => ['status', 'n'], 'PAR ORIGEN' => ['par_origen', 't'],
        'ICVEIEPARTICIPANTE' => ['icveie_participante', 'n'], 'ICVECZPARTICIPANTE' => ['icvecz_participante', 'n'], 'IDTIPOROLPARTICIPANTE' => ['id_tipo_rol_participante', 'n'],
        'IDROLPARTICIPANTE' => ['id_rol_participante', 'n'], 'ROLPARTICIPANTE' => ['rol_participante', 't'], 'CDESSUBPROYECTO' => ['cdessubproyecto', 't'],
        'RFCPARTICIPANTE' => ['rfc_participante', 'r'], 'NOMBREPARTICIPANTE' => ['nombre_participante', 't'], 'PATERNOPARTICIPANTE' => ['paterno_participante', 't'],
        'MATERNOPARTICIPANTE' => ['materno_participante', 't'], 'SEXOPARTICIPANTE' => ['sexo_participante', 't'], 'APROBADO' => ['aprobado', 'n'], 'MATERIAL' => ['material', 't'],
        'FECHASITUACION' => ['fecha_situacion', 'd'], 'FMODIFICA' => ['fmodifica', 'h'], 'NOMBRECURSOID' => ['nombre_curso_id', 't'], 'FALTA' => ['f_alta', 'd'],
    ];

    /** Longitudes máximas de las columnas de texto. */
    private const LARGOS = ['clave_evento' => 40, 'nombre_evento' => 300, 'clasificacion' => 40, 'etapa' => 40, 'modalidad' => 60, 'formacion' => 60, 'tipo_evento' => 60, 'ie' => 60,
        'cz' => 80, 'mr' => 80, 'rol_facilitador' => 160, 'rol_participante' => 160, 'registrado_stps' => 10, 'fac_origen' => 10, 'par_origen' => 10, 'sexo_participante' => 10, 'nombre_curso_id' => 40,
        'paterno_figura' => 80, 'materno_figura' => 80, 'paterno_participante' => 80, 'materno_participante' => 80, 'crfc' => 13, 'rfc_participante' => 13];

    /** Cambios que sí importan para el seguimiento; el resto se refresca sin contarlo. */
    private const RELEVANTES = ['status', 'aprobado', 'nombre_evento', 'fecha_inicio', 'fecha_fin', 'etapa', 'modalidad', 'tematica', 'tipo_evento',
        'duracion', 'sesiones', 'participantes', 'icvecz_participante', 'id_rol_participante', 'crfc', 'observaciones'];

    private const FECHAS = ['fecha_inicio' => 'Y-m-d', 'fecha_fin' => 'Y-m-d', 'fecha_situacion' => 'Y-m-d', 'f_alta' => 'Y-m-d', 'fecha_registro' => 'Y-m-d H:i:s', 'fmodifica' => 'Y-m-d H:i:s'];

    public function __construct(private readonly Clasificador $clasificador) {}

    public function importar(string $ruta, ?string $nombre = null, ?int $userId = null, ?string $rutaGuardada = null): RafImportacion
    {
        $filas = $this->leer($ruta);

        return DB::transaction(function () use ($filas, $ruta, $nombre, $userId, $rutaGuardada): RafImportacion {
            $imp = RafImportacion::create(['archivo' => $nombre ?? basename($ruta), 'ruta' => $rutaGuardada, 'user_id' => $userId, 'filas' => count($filas)]);
            $avisos = [];
            $roles = $this->roles($filas, $avisos);
            $grupos = collect($filas)->groupBy('clave_evento');
            [$eventos, $imp->eventos_nuevos] = $this->guardarEventos($grupos);

            $nuevas = [];
            foreach ($grupos as $clave => $delEvento) {
                $existentes = $eventos[$clave]->wasRecentlyCreated ? collect() : RafRegistro::where('clave_evento', $clave)->get()->keyBy('rfc_participante');
                $vistos = [];
                foreach ($delEvento as $fila) {
                    $rfc = $fila['rfc_participante'];
                    if (isset($vistos[$rfc])) {
                        continue; // repetido dentro del mismo archivo
                    }
                    $vistos[$rfc] = true;
                    $fila['raf_evento_id'] = $eventos[$clave]->id;
                    $fila['figura_paef_id'] = $roles[$fila['id_tipo_rol_participante'].'-'.$fila['id_rol_participante']] ?? null;
                    if (! $actual = $existentes->get($rfc)) {
                        $nuevas[] = $fila + ['raf_importacion_id' => $imp->id, 'vigente' => true, 'created_at' => now(), 'updated_at' => now()];
                        $imp->nuevas++;

                        continue;
                    }
                    $this->actualizar($actual, $fila, $imp) ? $imp->actualizadas++ : $imp->sin_cambio++;
                }
                $this->retirarAusentes($existentes, array_keys($vistos), $delEvento->max('fmodifica'), $imp);
            }
            // 35 renglones x 58 columnas: por debajo del límite de 2,100 parámetros de SQL Server
            foreach (array_chunk($nuevas, 35) as $bloque) {
                DB::table('raf_registros')->insert($bloque);
            }

            $imp->figuras_nuevas = $this->completarFiguras($filas, $avisos);
            $this->conciliarAgenda($grupos->keys()->all());
            $imp->avisos = array_merge($avisos, $this->revisar($eventos, $grupos));
            $imp->save();

            return $imp;
        });
    }

    /** @return list<array<string, mixed>> */
    private function leer(string $ruta): array
    {
        $libro = LectorExcel::abrir($ruta);
        $hoja = $libro->getSheet(0);
        $mapa = [];
        $filas = [];
        foreach ($hoja->getRowIterator() as $renglon) {
            $celdas = [];
            $iterador = $renglon->getCellIterator();
            $iterador->setIterateOnlyExistingCells(true);
            foreach ($iterador as $col => $celda) {
                $celdas[$col] = $celda->getValue();
            }
            if (! $mapa) {
                $mapa = $this->encabezados($celdas);
                if (! $mapa && $renglon->getRowIndex() > 10) {
                    break;
                }

                continue;
            }
            $fila = [];
            foreach ($mapa as $col => [$campo, $tipo]) {
                $v = $celdas[$col] ?? null;
                $fila[$campo] = match ($tipo) {
                    'n' => Texto::entero($v),
                    'm' => is_numeric($v) ? round((float) $v, 2) : null,
                    'r' => mb_substr(Texto::rfc($v), 0, 13),
                    'd' => Texto::fecha($v)?->format('Y-m-d'),
                    'h' => Texto::fecha($v)?->format('Y-m-d H:i:s'),
                    'x' => Texto::limpiar($v),
                    default => ($s = Texto::limpiar($v)) === null ? null : mb_substr($s, 0, self::LARGOS[$campo] ?? 120),
                };
            }
            if (! preg_match('/^[A-Z]+-\d+-/', (string) ($fila['clave_evento'] ?? ''))) {
                continue; // pie del reporte de Crystal
            }
            foreach (self::COLUMNAS as [$campo]) {
                $fila[$campo] ??= $campo === 'rfc_participante' ? '' : null;
            }
            $fila['crfc'] = $fila['crfc'] ?: null;
            $filas[] = $fila;
        }
        $libro->disconnectWorksheets();
        if (! $mapa) {
            throw new RuntimeException('El archivo no tiene los encabezados del reporte RAF (ClaveEvento, RfcParticipante, Status, aprobado…).');
        }
        if (! $filas) {
            throw new RuntimeException('El reporte RAF no contiene eventos.');
        }

        return $filas;
    }

    private function encabezados(array $celdas): array
    {
        $mapa = [];
        foreach ($celdas as $col => $texto) {
            $n = Texto::normalizar(is_scalar($texto) ? (string) $texto : '');
            // La columna del nombre llega como "Nombre del evento" o como "Column1", según se exporte
            if (in_array($n, ['COLUMN1', 'NOMBREEVENTO', 'EVENTO', 'NOMBRE EVENTO'], true)) {
                $n = 'NOMBRE DEL EVENTO';
            }
            if (isset(self::COLUMNAS[$n])) {
                $mapa[$col] = self::COLUMNAS[$n];
            }
        }
        $campos = array_column($mapa, 0);
        $faltan = array_diff(['clave_evento', 'nombre_evento', 'rfc_participante', 'status', 'aprobado', 'fecha_fin', 'tipo_evento', 'id_rol_participante'], $campos);

        return $faltan ? [] : $mapa;
    }

    private function roles(array $filas, array &$avisos): array
    {
        $roles = RolOperativo::all()->mapWithKeys(fn ($r) => [$r->id_tipo_rol.'-'.$r->id_rol => $r->figura_paef_id])->all();
        foreach ($filas as $f) {
            $k = $f['id_tipo_rol_participante'].'-'.$f['id_rol_participante'];
            if ($f['id_rol_participante'] !== null && ! array_key_exists($k, $roles)) {
                RolOperativo::create(['id_tipo_rol' => $f['id_tipo_rol_participante'] ?? 1, 'id_rol' => $f['id_rol_participante'], 'nombre' => $f['rol_participante'] ?? $k]);
                $roles[$k] = null;
                $avisos[] = "Rol nuevo en el RAF: «{$f['rol_participante']}». Asígnale su renglón del PAEF en Catálogos → Roles; mientras tanto no cuenta para las metas.";
            }
        }

        return $roles;
    }

    private function guardarEventos($grupos): array
    {
        $zonas = CoordinacionZona::pluck('id')->all();
        $eventos = [];
        $nuevos = 0;
        foreach ($grupos as $clave => $filas) {
            $f = $filas->sortByDesc('fmodifica')->first();
            $evento = RafEvento::firstOrNew(['clave' => $clave]);
            if ($evento->exists && $f['fmodifica'] && RafRegistro::where('clave_evento', $clave)->max('fmodifica') > $f['fmodifica']) {
                $eventos[$clave] = $evento;

                continue;
            }
            $fin = Texto::fecha($f['fecha_fin'] ?? $f['fecha_inicio']);
            $evento->fill([
                'nombre' => $f['nombre_evento'] ?? $clave, 'ejercicio' => $f['evento_annio'] ?? $fin?->year ?? now()->year,
                'trimestre' => $fin?->quarter, 'mes' => $fin?->month, 'fecha_inicio' => $f['fecha_inicio'], 'fecha_fin' => $f['fecha_fin'],
                'coordinacion_zona_id' => in_array($f['icvecz'], $zonas, true) ? $f['icvecz'] : null, 'clasificacion' => $f['clasificacion'],
                'etapa' => $f['etapa'], 'modalidad' => $f['modalidad'], 'tipo_evento' => $f['tipo_evento'], 'tematica' => $f['tematica'],
                'duracion' => $f['duracion'], 'status' => $f['status'], 'rfc_formador' => $f['crfc'],
                'nombre_formador' => trim(implode(' ', array_filter([$f['nombre_figura'], $f['paterno_figura'], $f['materno_figura']]))) ?: null,
            ]);
            if (! $evento->tema_manual) {
                $evento->tema_paef_id = $this->clasificador->temaPara($evento->nombre, $evento->tipo_evento);
            }
            $evento->curso_id = $this->clasificador->cursoPara($evento);
            $nuevos += $evento->exists ? 0 : 1;
            $evento->save();
            $eventos[$clave] = $evento;
        }

        return [$eventos, $nuevos];
    }

    private function actualizar(RafRegistro $actual, array $fila, RafImportacion $imp): bool
    {
        $guardada = $this->comparable('fmodifica', $actual->getRawOriginal('fmodifica'));
        if ($guardada && $fila['fmodifica'] && $fila['fmodifica'] < $guardada) {
            return false; // el archivo es anterior a lo que ya tenemos
        }
        $cambios = [];
        foreach ($fila as $campo => $nuevo) {
            if ($this->comparable($campo, $actual->getRawOriginal($campo)) !== $this->comparable($campo, $nuevo)) {
                // No borrar con vacío lo que otra versión del reporte sí traía (fAlta no viene en todas)
                if ($nuevo === null && ! in_array($campo, self::RELEVANTES, true)) {
                    continue;
                }
                $cambios[$campo] = [$actual->getRawOriginal($campo), $nuevo];
            }
        }
        $reaparece = ! $actual->vigente;
        if (! $cambios && ! $reaparece) {
            return false;
        }
        $actual->forceFill(array_map(fn ($c) => $c[1], $cambios) + ['vigente' => true])->save();
        $relevantes = array_intersect_key($cambios, array_flip(self::RELEVANTES));
        foreach ($relevantes as $campo => [$antes, $despues]) {
            DB::table('raf_cambios')->insert(['raf_registro_id' => $actual->id, 'raf_importacion_id' => $imp->id, 'campo' => $campo,
                'anterior' => $antes, 'nuevo' => $despues, 'created_at' => now(), 'updated_at' => now()]);
        }

        return $relevantes !== [] || $reaparece;
    }

    /** Participantes que el RAF ya no incluye en un evento: se conservan, pero dejan de contar. */
    private function retirarAusentes($existentes, array $vistos, ?string $fmodifica, RafImportacion $imp): void
    {
        $vistos = array_flip($vistos);
        // Ojo: except() de Eloquent filtra por id del modelo, no por la llave RFC
        foreach ($existentes->filter(fn (RafRegistro $r) => $r->vigente && ! isset($vistos[$r->rfc_participante])) as $registro) {
            $guardada = $this->comparable('fmodifica', $registro->getRawOriginal('fmodifica'));
            if ($fmodifica && $guardada && $fmodifica < $guardada) {
                continue;
            }
            $registro->forceFill(['vigente' => false])->save();
            $imp->retiradas += $registro->rfc_participante === '' ? 0 : 1;
        }
    }

    private function comparable(string $campo, mixed $v): string
    {
        if ($v === null || $v === '') {
            return '';
        }
        if (isset(self::FECHAS[$campo])) {
            return Texto::fecha($v)?->format(self::FECHAS[$campo]) ?? '';
        }

        if (in_array($campo, ['nombre_evento', 'observaciones'], true)) {
            return str_replace(' ', '', Texto::normalizar((string) $v)); // comillas y espacios varían entre exportaciones
        }

        return is_numeric($v) && $campo !== 'rfc_participante' ? (string) (float) $v : (string) $v;
    }

    /** Da de alta a quien aparece en el RAF y no está en el padrón. No pisa datos de SASA ni el perfil. */
    private function completarFiguras(array $filas, array &$avisos): int
    {
        $ultimas = [];
        foreach ($filas as $f) {
            $rfc = $f['rfc_participante'];
            if ($rfc !== '' && (! isset($ultimas[$rfc]) || $f['fecha_fin'] >= $ultimas[$rfc]['fecha_fin'])) {
                $ultimas[$rfc] = $f;
            }
        }
        $zonas = CoordinacionZona::pluck('id')->all();
        $roles = RolOperativo::all()->mapWithKeys(fn ($r) => [$r->id_tipo_rol.'-'.$r->id_rol => $r->id])->all();
        $nuevas = 0;
        $invalidos = [];
        foreach (array_chunk($ultimas, 300, true) as $bloque) {
            $padron = Figura::withoutGlobalScopes()->whereIn('rfc', array_keys($bloque))->get()->keyBy('rfc');
            foreach ($bloque as $rfc => $f) {
                $figura = $padron->get($rfc) ?? new Figura(['rfc' => $rfc, 'origen' => 'raf']);
                if (! Texto::rfcValido((string) $rfc)) {
                    $invalidos[] = $rfc;
                }
                if (! $figura->nombre && $f['nombre_participante']) {
                    $figura->fill(['paterno' => $f['paterno_participante'], 'materno' => $f['materno_participante'], 'nombre' => $f['nombre_participante']]);
                }
                $figura->sexo ??= $f['sexo_participante'];
                if (! $figura->exists || $figura->origen === 'raf') {
                    $figura->coordinacion_zona_id = in_array($f['icvecz_participante'], $zonas, true) ? $f['icvecz_participante'] : null;
                    $figura->rol_operativo_id = $roles[$f['id_tipo_rol_participante'].'-'.$f['id_rol_participante']] ?? null;
                }
                $figura->nombre_completo ??= $rfc;
                $nuevas += $figura->exists ? 0 : 1;
                if ($figura->isDirty()) {
                    $figura->save();
                }
            }
        }
        if ($invalidos) {
            $avisos[] = 'RFC con formato irregular: '.implode(', ', array_slice($invalidos, 0, 10)).(count($invalidos) > 10 ? '…' : '');
        }

        return $nuevas;
    }

    private function conciliarAgenda(array $claves): void
    {
        foreach (array_chunk($claves, 300) as $bloque) {
            Evento::withoutGlobalScopes()->whereIn('clave_raf', $bloque)->where('estatus', '<>', EstatusEvento::Cancelado)
                ->update(['estatus' => EstatusEvento::Conciliado]);
        }
    }

    /** Cosas que conviene corregir en el RAF antes del corte. */
    private function revisar(array $eventos, $grupos): array
    {
        $eventos = collect($eventos);
        $avisos = [];
        $lista = fn ($c) => $c->keys()->take(8)->implode(', ').($c->count() > 8 ? '…' : '');
        if (($x = $eventos->whereNull('tema_paef_id'))->isNotEmpty()) {
            $avisos[] = $x->count().' eventos sin tema del PAEF: '.$lista($x).'. Asígnalo en Eventos RAF.';
        }
        if (($x = $eventos->filter(fn ($e) => $e->status === 1 && $e->fecha_fin?->isPast()))->isNotEmpty()) {
            $n = $x->keys()->sum(fn ($k) => $grupos[$k]->where('rfc_participante', '<>', '')->count());
            $avisos[] = $x->count()." eventos ya pasaron y siguen sin cerrarse en el RAF; sus {$n} participaciones no cuentan: ".$lista($x).'.';
        }
        if (($x = $eventos->filter(fn ($e) => $e->status === 2 && $grupos[$e->clave]->where('rfc_participante', '<>', '')->isEmpty() && $e->etapa !== 'Inducción'))->isNotEmpty()) {
            $avisos[] = $x->count().' eventos cerrados sin lista de participantes: '.$lista($x).'.';
        }
        if (($x = $eventos->filter(fn ($e) => $e->fecha_inicio && $e->fecha_inicio->year !== $e->ejercicio))->isNotEmpty()) {
            $avisos[] = 'Fecha de inicio de otro año: '.$x->map(fn ($e) => "{$e->clave} ({$e->fecha_inicio->format('d/m/Y')})")->implode(', ').'.';
        }

        return $avisos;
    }
}
