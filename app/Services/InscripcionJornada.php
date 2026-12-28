<?php

namespace App\Services;

use App\Models\Constancia;
use App\Models\Curso;
use App\Models\Figura;
use App\Models\Jornada;
use App\Models\JornadaInscripcion;
use App\Models\RafRegistro;
use App\Models\User;
use App\Support\Texto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Reglas de inscripción a una jornada: las mismas para la figura en línea y para DSE desde el panel. */
class InscripcionJornada
{
    /** Figura activa con ese RFC y esa CURP. No dice cuál de los dos falló, para no confirmar si alguien está en el padrón. */
    public function identificar(string $rfc, string $curp): ?Figura
    {
        $rfc = Texto::rfc($rfc);
        $curp = Texto::rfc($curp);
        if (! Texto::rfcValido($rfc) || ! preg_match('/^[A-Z]{4}\d{6}[HMX][A-Z]{5}[A-Z0-9]\d$/', $curp)) {
            return null;
        }

        return Figura::withoutGlobalScopes()->where('rfc', $rfc)->where('curp', $curp)->disponibles()->first();
    }

    /**
     * Cursos que la figura ya aprobó, por constancia o por el RAF: no se le vuelven a ofrecer.
     *
     * @return Collection<int, int>
     */
    public function aprobados(Figura $figura): Collection
    {
        $porConstancia = Constancia::where('figura_id', $figura->id)->pluck('curso_id');
        $porRaf = RafRegistro::acreditados()->where('raf_registros.rfc_participante', $figura->rfc)
            ->join('raf_eventos as e', 'e.id', '=', 'raf_registros.raf_evento_id')->whereNotNull('e.curso_id')->pluck('e.curso_id');

        return $porConstancia->merge($porRaf)->map(fn (mixed $id): int => (int) $id)->unique()->values();
    }

    /** @return Collection<int, JornadaInscripcion> */
    public function inscripciones(Jornada $jornada, Figura $figura): Collection
    {
        return $jornada->inscripciones()->with('curso')->where('figura_id', $figura->id)->orderBy('orden')->get();
    }

    /**
     * Cursos de la jornada que la figura todavía puede tomar.
     *
     * @return Collection<int, Curso>
     */
    public function disponibles(Jornada $jornada, Figura $figura): Collection
    {
        $fuera = $this->aprobados($figura)->merge($this->inscripciones($jornada, $figura)->pluck('curso_id'));

        return $jornada->cursos()->get()->reject(fn (Curso $c) => $fuera->contains($c->id))->values();
    }

    /**
     * Inscribe los cursos en el orden dado, después de los que ya tenga.
     *
     * @param  list<int>  $cursos
     * @return Collection<int, JornadaInscripcion>
     *
     * @throws ValidationException
     */
    public function inscribir(Jornada $jornada, Figura $figura, array $cursos, ?string $correo, string $origen = 'figura', ?User $quien = null): Collection
    {
        $cursos = array_values(array_unique(array_map('intval', array_filter($cursos))));
        $correo = Texto::limpiar($correo);
        Validator::make(['correo' => $correo], ['correo' => ['nullable', 'email', 'max:160']], [], ['correo' => 'correo electrónico'])->validate();

        $error = match (true) {
            $origen === 'figura' && ! $jornada->inscripcionAbierta() => 'La inscripción a esta jornada no está abierta.',
            ! $figura->activa => 'Solo pueden inscribirse figuras activas en el padrón.',
            $cursos === [] => 'Elige al menos un curso.',
            default => null,
        };
        $actuales = $this->inscripciones($jornada, $figura);
        $disponibles = $this->disponibles($jornada, $figura)->pluck('id');
        $error ??= match (true) {
            $actuales->count() + count($cursos) > $jornada->max_cursos => "En esta jornada se pueden tomar máximo {$jornada->max_cursos} cursos.",
            collect($cursos)->diff($disponibles)->isNotEmpty() => 'Alguno de los cursos no está disponible: no se ofrece en esta jornada, ya lo aprobaste o ya estás inscrita(o).',
            default => null,
        };
        if ($error) {
            throw ValidationException::withMessages(['cursos' => $error]);
        }

        return DB::transaction(function () use ($jornada, $figura, $cursos, $correo, $origen, $quien, $actuales): Collection {
            $orden = (int) $actuales->max('orden');

            return collect($cursos)->map(fn (int $curso, int $k) => $jornada->inscripciones()->create([
                'figura_id' => $figura->id, 'curso_id' => $curso, 'orden' => $orden + $k + 1, 'correo' => $correo, 'origen' => $origen, 'user_id' => $quien?->id,
            ]));
        });
    }

    /**
     * Corrige el curso o el correo de una inscripción que todavía no se envía a la Dirección Nacional.
     *
     * @throws ValidationException
     */
    public function cambiar(JornadaInscripcion $inscripcion, int $curso, ?string $correo): JornadaInscripcion
    {
        $correo = Texto::limpiar($correo);
        Validator::make(['correo' => $correo], ['correo' => ['nullable', 'email', 'max:160']], [], ['correo' => 'correo electrónico'])->validate();
        $figura = $inscripcion->figura;
        $error = match (true) {
            $inscripcion->yaSolicitada() => 'Ese curso ya se solicitó a la Dirección Nacional; ya no se puede cambiar.',
            $curso !== $inscripcion->curso_id && ! $this->disponibles($inscripcion->jornada, $figura)->contains('id', $curso) => 'Ese curso no está disponible: no se ofrece en esta jornada, ya lo acreditó o ya está inscrita(o).',
            default => null,
        };
        if ($error) {
            throw ValidationException::withMessages(['cursos' => $error]);
        }

        $inscripcion->update(['curso_id' => $curso, 'correo' => $correo]);

        return $inscripcion;
    }

    /**
     * Quita un curso que todavía no se envía a la Dirección Nacional; si era el 1.º, el 2.º pasa a ser el 1.º.
     *
     * @throws ValidationException
     */
    public function quitar(JornadaInscripcion $inscripcion): void
    {
        if ($inscripcion->yaSolicitada()) {
            throw ValidationException::withMessages(['cursos' => 'Ese curso ya se solicitó a la Dirección Nacional; para darlo de baja avisa a DSE.']);
        }

        DB::transaction(function () use ($inscripcion): void {
            $inscripcion->delete();
            $restantes = JornadaInscripcion::where('jornada_id', $inscripcion->jornada_id)->where('figura_id', $inscripcion->figura_id)->orderBy('orden')->get();
            foreach ($restantes->values() as $i => $r) {
                if ($r->orden !== $i + 1 && ! $r->yaSolicitada()) {
                    $r->update(['orden' => $i + 1]);
                }
            }
        });
    }
}
