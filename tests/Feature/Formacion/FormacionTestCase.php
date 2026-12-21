<?php

namespace Tests\Feature\Formacion;

use App\Models\Curso;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

abstract class FormacionTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Curso::olvidar();
        $this->seed(CatalogosSeeder::class);
    }

    /** Escribe un reporte RAF mínimo con personas ficticias. */
    protected function reporteRaf(array $filas): string
    {
        $base = ['EventoAnnio' => 2026, 'icveie' => 17, 'ie' => 'MORELOS', 'icvecz' => 1, 'cz' => 'CUERNAVACA', 'Clasificacion' => 'Coordinación de Zona', 'ClaveEvento' => 'CZ-17-01-001-26',
            'Nombre del evento' => 'E07. USO DE LAS TICCAD', 'Etapa' => 'Continua', 'Modalidad' => 'A distancia', 'Tematica' => 'Informática', 'crfc' => 'FOFO800101AA1', 'nombreFigura' => 'FORMADORA', 'TipoEvento' => 'Curso',
            'FechaRegistro' => '10/02/2026 12:00:00 a. m.', 'FechaInicio' => '09/02/2026', 'FechaFin' => '10/02/2026', 'Duracion' => '4', 'Participantes' => 2, 'Sesiones' => 1, 'Status' => 2, 'icveczParticipante' => 1,
            'idTipoRolParticipante' => 1, 'idRolParticipante' => 155, 'rolParticipante' => 'PVS QUE APOYA EN ASESORIA EDUCATIVA HISPANOHABLANTE', 'RfcParticipante' => 'AAAA800101AA1', 'nombreParticipante' => 'ANA',
            'paternoParticipante' => 'ALFA', 'maternoParticipante' => 'BETA', 'aprobado' => 1, 'fmodifica' => '10/02/2026 01:00:00 p. m.'];
        $datos = [array_keys($base)];
        foreach ($filas as $f) {
            $datos[] = array_values(array_merge($base, $f));
        }

        return $this->excel(['Sheet1' => $datos]);
    }

    protected function excel(array $hojas): string
    {
        $libro = new Spreadsheet;
        $libro->removeSheetByIndex(0);
        foreach ($hojas as $titulo => $datos) {
            $libro->createSheet()->setTitle($titulo)->fromArray($datos, null, 'A1', true);
        }
        $ruta = tempnam(sys_get_temp_dir(), 'sefe').'.xlsx';
        (new Xlsx($libro))->save($ruta);

        return $ruta;
    }
}
