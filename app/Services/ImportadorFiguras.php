<?php

namespace App\Services;

use App\Models\Anotacion;
use App\Models\Constancia;
use App\Models\CoordinacionZona;
use App\Models\Curso;
use App\Models\Figura;
use App\Models\RolOperativo;
use App\Support\Texto;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Padrón de figuras, por RFC. Reconoce solo:
 *  - la tabla de SASA (figurasOperativas_MOR / ViewFiguras), directa de SQL Server o exportada a Excel,
 *  - la relación de PVS de convocatoria y continuidad,
 *  - el libro "BD FORMACIÓN" (padrón, constancias de JORNADAS y encuesta de cursos).
 * Nunca toca el perfil formativo ni las anotaciones capturadas por los formadores.
 */
class ImportadorFiguras
{
    /** Hojas del libro BD FORMACIÓN que sí aportan datos; el resto son cruces intermedios. */
    private const HOJAS_BD = ['BD FORMACIÓN', 'JORNADAS', 'Hoja2'];

    /** campo => encabezados equivalentes en SASA, sin importar mayúsculas ni guiones */
    private const ALIAS = [
        'rfc' => ['RFC', 'CRFC', 'RFE', 'CRFE'], 'id_figura_sasa' => ['IDFIGURA', 'ICVEFIGURA', 'IDFIGURAOPERATIVA'], 'curp' => ['CURP', 'CCURP'],
        'paterno' => ['PATERNO', 'CPATERNO', 'APELLIDOPATERNO'], 'materno' => ['MATERNO', 'CMATERNO', 'APELLIDOMATERNO'], 'nombre' => ['NOMBRE', 'CNOMBRE', 'NOMBRES'],
        'nombre_completo' => ['NOMBRECOMPLETO', 'CNOMBRECOMPLETO'], 'sexo' => ['SEXO', 'CSEXO'], 'fecha_nacimiento' => ['FNACIMIENTO', 'FECHANACIMIENTO'],
        'escolaridad' => ['ESCOLARIDAD', 'CDESESCOLARIDAD'], 'telefono' => ['TELEFONO', 'CTELEFONO', 'CELULAR'], 'email' => ['EMAILPERSONAL', 'EMAIL', 'CORREO', 'CEMAIL'],
        'municipio' => ['MUNICIPIO', 'CDESMUNICIPIO'], 'localidad' => ['LOCALIDAD', 'CDESLOCALIDAD'], 'zona' => ['CZ', 'ICVECZ', 'CDESCZ'],
        'rol' => ['ICVEROLFO', 'IDROL', 'ROL'], 'nombre_rol' => ['DESCROL', 'CDESROLFO', 'NOMBREFIGURA', 'ROL'], 'fecha_registro' => ['FREGISTRO', 'FECHAREGISTRO', 'FALTA'],
        'fecha_rol' => ['FROL', 'FECHAROL'], 'subproyecto' => ['SUBPROYECTO', 'CDESSUBPROYECTO'], 'dependencia' => ['DESCDEPENDENCIA', 'DEPENDENCIA'],
        'situacion' => ['DESCSITUACION', 'STATUS', 'ESTATUS', 'SITUACION', 'CDESSITUACION'], 'fecha_situacion' => ['FSITUACION', 'FECHASITUACION'],
        'tipo_vinculacion' => ['TIPOVINCULACION'], 'folio' => ['FOLIO', 'CFOLIO'], 'convocatoria' => ['COLUMNA1', 'CONVOCATORIA'],
    ];

    private array $zonas = [];

    private array $roles = [];

    private array $rolesPorNombre = [];

    /** @return array<string, int> */
    public function importar(string $ruta): array
    {
        $libro = LectorExcel::abrir($ruta, 20000, self::HOJAS_BD);
        $filas = [];
        $extras = [];
        foreach ($libro->getAllSheets() as $hoja) {
            $datos = LectorExcel::matriz($hoja);
            $enc = array_map(fn ($c) => $this->clave(is_scalar($c) ? (string) $c : ''), $datos[0] ?? []);
            $segunda = array_map(fn ($c) => $this->clave(is_scalar($c) ? (string) $c : ''), $datos[1] ?? []);

            if (count(array_keys($segunda, 'RFC', true)) > 2 && in_array('SITUACIONDELCURSO', $segunda, true)) {
                $extras[] = ['constancias', $datos];
            } elseif (collect($enc)->contains(fn ($e) => str_contains($e, 'CURSOTEGUSTARIATOMAR'))) {
                $extras[] = ['encuesta', $datos];
            } elseif (array_intersect($enc, self::ALIAS['rfc']) && array_intersect($enc, self::ALIAS['zona'])) {
                foreach (array_slice($datos, 1) as $d) {
                    $filas[] = $this->conAlias($enc, $d, in_array('PATERNO', $enc, true) ? 'sasa' : 'relacion', $hoja->getTitle());
                }
            } elseif (Texto::rfcValido(Texto::rfc($datos[0][3] ?? ''))) { // hoja CONVOCATORIA, sin encabezados
                foreach ($datos as $d) {
                    $filas[] = ['zona' => $d[0], 'folio' => $d[2], 'rfc' => $d[3], 'nombre_completo' => $d[4], 'rol' => $d[5], 'nombre_rol' => $d[6] ?? null,
                        'convocatoria' => $hoja->getTitle(), 'origen' => 'relacion'];
                }
            }
        }
        if (! $filas && ! $extras) {
            throw new RuntimeException('No se reconoció el archivo. Usa la tabla de figuras de SASA (con encabezados), la relación de PVS o el libro BD FORMACIÓN.');
        }
        $cuenta = $this->guardar($filas);
        foreach ($extras as [$tipo, $datos]) {
            $cuenta += $tipo === 'constancias' ? $this->constancias($datos) : $this->encuesta($datos);
        }

        return $cuenta;
    }

    /** Lee la tabla de SASA directamente desde la conexión configurada (SQL Server). */
    public function sincronizar(string $conexion = 'sasa', ?string $tabla = null): array
    {
        $filas = [];
        foreach (DB::connection($conexion)->table($tabla ?? config('sefe.tabla_figuras'))->cursor() as $r) {
            $r = (array) $r;
            $filas[] = $this->conAlias(array_map($this->clave(...), array_keys($r)), array_values($r), 'sasa', '');
        }

        return $this->guardar($filas);
    }

    /** Qué columnas reconoce el sistema; sirve para validar la tabla antes de la primera carga. */
    public function revisarColumnas(string $conexion, string $tabla): array
    {
        $columnas = Schema::connection($conexion)->getColumnListing($tabla) ?: array_keys((array) DB::connection($conexion)->table($tabla)->first());
        $claves = array_map($this->clave(...), $columnas);
        $salida = [];
        foreach (self::ALIAS as $campo => $alias) {
            $k = collect($alias)->map(fn ($a) => array_search($a, $claves, true))->first(fn ($i) => $i !== false);
            $salida[$campo] = $k === null ? null : $columnas[$k];
        }

        return $salida;
    }

    private function clave(string $encabezado): string
    {
        return str_replace(' ', '', Texto::normalizar($encabezado));
    }

    private function conAlias(array $enc, array $d, string $origen, string $hoja): array
    {
        $fila = ['origen' => $origen];
        foreach (self::ALIAS as $campo => $alias) {
            foreach ($alias as $a) {
                $k = array_search($a, $enc, true);
                if ($k !== false && Texto::limpiar($d[$k] ?? null) !== null && ! ($campo === 'rol' && ! is_numeric(Texto::limpiar($d[$k])))) {
                    $fila[$campo] = $d[$k];
                    break;
                }
            }
        }
        if ($origen === 'relacion') {
            // Aquí NOMBRE trae el nombre completo, y en CONTINUIDAD viene en una columna sin encabezado después de la CURP
            $fila['nombre_completo'] = $fila['nombre'] ?? $fila['nombre_completo'] ?? $d[(int) array_search('CCURP', $enc, true) + 1] ?? null;
            unset($fila['nombre']);
            $fila['convocatoria'] ??= $hoja;
        } else {
            $fila['datos_sasa'] = collect($enc)->mapWithKeys(fn ($e, $i) => [$e => Texto::limpiar($d[$i] ?? null)])->filter(fn ($v) => $v !== null)->all();
        }

        return $fila;
    }

    private function guardar(array $filas): array
    {
        $this->zonas = CoordinacionZona::pluck('nombre', 'id')->map(fn ($n) => Texto::normalizar($n))->all();
        $this->roles = RolOperativo::where('id_tipo_rol', 1)->pluck('id', 'id_rol')->all();
        $this->rolesPorNombre = RolOperativo::orderByDesc('id')->get()->mapWithKeys(fn ($r) => [Texto::normalizar($r->nombre) => $r->id])->all();
        $cuenta = ['nuevas' => 0, 'actualizadas' => 0, 'omitidas' => 0, 'repetidas' => 0, 'bajas' => 0];

        // Una persona puede venir varias veces: gana la activa y, entre iguales, la del rol más reciente
        $porRfc = [];
        foreach ($filas as $f) {
            $datos = $this->preparar($f);
            if (! Texto::rfcValido($datos['rfc'])) {
                $cuenta['omitidas'] += array_filter(array_diff_key($f, ['origen' => 1, 'convocatoria' => 1, 'datos_sasa' => 1])) ? 1 : 0;

                continue;
            }
            $previo = $porRfc[$datos['rfc']] ?? null;
            $cuenta['repetidas'] += $previo ? 1 : 0;
            $peso = fn ($d) => [(int) ($d['activa'] ?? true), (string) ($d['fecha_rol'] ?? '')];
            if (! $previo || $peso($datos) >= $peso($previo)) {
                $porRfc[$datos['rfc']] = $datos;
            }
        }

        DB::transaction(function () use ($porRfc, &$cuenta): void {
            foreach (array_chunk($porRfc, 300, true) as $bloque) {
                $padron = Figura::withoutGlobalScopes()->whereIn('rfc', array_map('strval', array_keys($bloque)))->get()->keyBy('rfc');
                foreach ($bloque as $rfc => $datos) {
                    $figura = $padron->get($rfc) ?? new Figura;
                    $eraSasa = $figura->origen === 'sasa';
                    $eraActiva = $figura->exists && $figura->activa;
                    $yaTieneNombre = (bool) $figura->nombre;
                    if ($eraSasa && $datos['origen'] !== 'sasa') {
                        // SASA manda: las relaciones en Excel solo completan huecos
                        $datos = array_filter($datos, fn ($v, $k) => $v !== null && $figura->{$k} === null, ARRAY_FILTER_USE_BOTH);
                    }
                    if ($yaTieneNombre && empty($datos['nombre'])) {
                        unset($datos['nombre_completo']);
                    }
                    if (isset($datos['datos_sasa']) && $figura->datos_sasa == $datos['datos_sasa']) {
                        unset($datos['datos_sasa']); // el cifrado cambia en cada guardado aunque el dato sea igual
                    }
                    $figura->fill(array_filter($datos, fn ($v) => $v !== null)); // un vacío no borra lo que ya hay
                    if ($figura->isDirty()) {
                        $cuenta[$figura->exists ? 'actualizadas' : 'nuevas']++;
                        $figura->save();
                    }
                    $cuenta['bajas'] += $eraActiva && ! $figura->activa ? 1 : 0;
                }
            }
        });

        return $cuenta;
    }

    private function preparar(array $f): array
    {
        $t = fn (string $k, int $max = 120) => ($v = Texto::limpiar($f[$k] ?? null)) === null ? null : mb_substr($v, 0, $max);
        $d = fn (string $k) => Texto::fecha($f[$k] ?? null)?->format('Y-m-d');
        $rfc = Texto::rfc($f['rfc'] ?? '');
        $situacion = $t('situacion');
        $partes = trim(implode(' ', array_filter([$t('paterno', 80), $t('materno', 80), $t('nombre')])));

        return [
            'rfc' => $rfc, 'id_figura_sasa' => Texto::entero($f['id_figura_sasa'] ?? null), 'curp' => $t('curp', 18),
            'paterno' => $t('paterno', 80), 'materno' => $t('materno', 80), 'nombre' => $t('nombre'),
            'nombre_completo' => $partes ?: ($t('nombre_completo', 250) ?? $rfc), 'sexo' => $t('sexo', 10), 'fecha_nacimiento' => $d('fecha_nacimiento'),
            'escolaridad' => $t('escolaridad'), 'telefono' => $t('telefono', 60), 'email' => $t('email', 160), 'municipio' => $t('municipio'), 'localidad' => $t('localidad', 160),
            'coordinacion_zona_id' => $this->zona($f['zona'] ?? null), 'rol_operativo_id' => $this->rol($f['rol'] ?? null, $t('nombre_rol', 160)),
            'fecha_registro' => $d('fecha_registro'), 'fecha_rol' => $d('fecha_rol'), 'subproyecto' => $t('subproyecto'), 'dependencia' => $t('dependencia', 200),
            'situacion' => $situacion, 'fecha_situacion' => $d('fecha_situacion'), 'tipo_vinculacion' => $t('tipo_vinculacion', 80), 'folio' => $t('folio', 40),
            'convocatoria' => ($c = $t('convocatoria', 50)) ? mb_convert_case($c, MB_CASE_TITLE) : null,
            // Sin columna de estatus no se concluye nada: una relación vieja no debe reactivar a quien ya es baja
            'activa' => $situacion === null ? null : ! preg_match('/INACTIV|BAJA|SUSPEND|CANCEL/', Texto::normalizar($situacion)), 'origen' => $f['origen'], 'datos_sasa' => $f['datos_sasa'] ?? null,
        ];
    }

    private function zona(mixed $v): ?int
    {
        if (($n = Texto::entero($v)) !== null) {
            return isset($this->zonas[$n]) ? $n : null;
        }
        $v = Texto::normalizar(Texto::limpiar($v));

        $id = $v === '' ? false : array_search($v, $this->zonas, true); // la zona 0 son oficinas estatales

        return $id === false ? null : (int) $id;
    }

    private function rol(mixed $id, ?string $nombre): ?int
    {
        $id = Texto::entero($id);
        if ($id !== null) {
            return $this->roles[$id] ??= RolOperativo::create(['id_tipo_rol' => 1, 'id_rol' => $id, 'nombre' => $nombre ?? "ROL {$id}"])->id;
        }
        $n = Texto::normalizar($nombre);

        return $this->rolesPorNombre[$n] ?? match (true) {
            $n === '' => null,
            str_contains($n, 'TECNICO DOCENTE') => $this->roles[1] ?? null,
            str_contains($n, 'COORDINACION DE ZONA') => $this->roles[41] ?? null,
            str_contains($n, 'PERSONAL INSTITUCIONAL') => $this->roles[40] ?? null,
            default => null,
        };
    }

    /** Hoja JORNADAS: un bloque de columnas por curso, cada uno con su RFC, situación y fecha. */
    private function constancias(array $datos): array
    {
        $inicios = array_keys(array_map(fn ($c) => $this->clave((string) $c), $datos[1]), 'RFC', true);
        $padron = Figura::withoutGlobalScopes()->pluck('id', 'rfc');
        $cuenta = ['constancias' => 0, 'constancias_sin_figura' => 0];
        foreach ($inicios as $i => $col) {
            if (! $curso = Curso::reconocer((string) ($datos[0][$col] ?? ''))) {
                continue;
            }
            $fin = $inicios[$i + 1] ?? $col + 4;
            foreach (array_slice($datos, 2) as $d) {
                $celdas = collect(range($col + 1, $fin - 1))->map(fn ($c) => Texto::limpiar($d[$c] ?? null))->filter();
                $situacion = $celdas->first(fn ($v) => str_starts_with(Texto::normalizar($v), 'APROBADO'));
                $fecha = $celdas->map($this->fechaLarga(...))->filter()->first();
                $rfc = Texto::rfc($d[$col] ?? '');
                if (! Texto::rfcValido($rfc) || (! $situacion && ! $fecha)) {
                    continue;
                }
                if (! isset($padron[$rfc])) {
                    $cuenta['constancias_sin_figura']++;

                    continue;
                }
                $c = Constancia::updateOrCreate(['figura_id' => $padron[$rfc], 'curso_id' => $curso->id, 'ejercicio' => $fecha?->year ?? now()->year],
                    array_filter(['situacion' => $situacion, 'fecha' => $fecha?->format('Y-m-d')]));
                $cuenta['constancias'] += $c->wasRecentlyCreated ? 1 : 0;
            }
        }

        return $cuenta;
    }

    private function fechaLarga(string $v): ?Carbon
    {
        $meses = ['ENERO', 'FEBRERO', 'MARZO', 'ABRIL', 'MAYO', 'JUNIO', 'JULIO', 'AGOSTO', 'SEPTIEMBRE', 'OCTUBRE', 'NOVIEMBRE', 'DICIEMBRE'];
        if (! preg_match('/(\d{1,2}) DE ([A-Z]+) DE (20\d{2})/', Texto::normalizar($v), $m) || ($mes = array_search($m[2], $meses, true)) === false || ! checkdate($mes + 1, (int) $m[1], (int) $m[3])) {
            return null;
        }

        return Carbon::create((int) $m[3], $mes + 1, (int) $m[1]);
    }

    /** Encuesta "¿Qué curso te gustaría tomar?": se guarda como interés de la figura. */
    private function encuesta(array $datos): array
    {
        $enc = array_map(fn ($c) => $this->clave((string) $c), $datos[0]);
        $cRfc = collect($enc)->search(fn ($e) => str_starts_with($e, 'RFC'));
        $cHomo = array_search('HOMOCLAVE', $enc, true);
        $cursos = array_keys(array_filter($enc, fn ($e) => str_contains($e, 'CURSOTEGUSTARIATOMAR')));
        $padron = Figura::withoutGlobalScopes()->pluck('id', 'rfc');
        $cuenta = ['intereses' => 0, 'intereses_sin_figura' => 0];
        foreach (array_slice($datos, 1) as $d) {
            $base = Texto::rfc($d[$cRfc] ?? '');
            if ($base === '') {
                continue;
            }
            $rfc = strlen($base) >= 13 || $cHomo === false ? substr($base, 0, 13) : $base.Texto::rfc($d[$cHomo] ?? '');
            $id = $padron[$rfc] ?? (strlen($base) >= 10 ? $padron->first(fn ($v, $k) => str_starts_with((string) $k, substr($base, 0, 10))) : null);
            if (! $id) {
                $cuenta['intereses_sin_figura']++;

                continue;
            }
            foreach ($cursos as $c) {
                if ($curso = Curso::reconocer((string) ($d[$c] ?? ''))) {
                    $a = Anotacion::firstOrCreate(['figura_id' => $id, 'tipo' => 'interes', 'curso_id' => $curso->id], ['texto' => 'Respuesta de la encuesta de cursos en línea']);
                    $cuenta['intereses'] += $a->wasRecentlyCreated ? 1 : 0;
                }
            }
        }

        return $cuenta;
    }
}
