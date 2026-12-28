<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Renglón del PAEF (tipo de figura) y lo que debe cubrir en el año: curso, reunión de balance, visita, presencial. */
class FiguraPaef extends Model
{
    use RegistraBitacora;

    /** Cómo se agrupan los renglones en los reportes de figuras educativas. */
    public const GRUPOS = ['pvs' => 'PVS', 'voluntarias' => 'Personas voluntarias', 'tecnicos' => 'Técnicos docentes', 'personal' => 'Personal institucional'];

    /** Nombre corto de cada renglón, para listas donde el nombre completo no cabe. */
    public const ABREVIATURAS = [
        'asesoria_hh' => 'Asesoría HH', 'asesoria_bil' => 'Asesoría bilingüe', 'formacion_hh' => 'Formación HH', 'formacion_bil' => 'Formación bilingüe',
        'otras_pvs' => 'Otras PVS', 'aliadas' => 'Inst. aliadas', 'personal_cz' => 'Personal CZ', 'personal_ie' => 'Personal IE', 'tecnico' => 'Técnico docente',
    ];

    public function abreviatura(): string
    {
        return self::ABREVIATURAS[$this->clave] ?? $this->nombre;
    }

    protected $table = 'figuras_paef';

    protected $guarded = [];

    protected $casts = [
        'requiere_curso' => 'boolean', 'requiere_reunion' => 'boolean', 'requiere_visita' => 'boolean',
        'requiere_presencial' => 'boolean', 'es_asesoria' => 'boolean',
    ];

    public function roles(): HasMany
    {
        return $this->hasMany(RolOperativo::class);
    }
}
