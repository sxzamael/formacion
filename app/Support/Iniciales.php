<?php

namespace App\Support;

use App\Models\Apariencia;
use Filament\AvatarProviders\Contracts\AvatarProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/** Iniciales dibujadas aquí mismo: el avatar por defecto manda el nombre de cada usuario a un sitio externo. */
class Iniciales implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $letras = collect(explode(' ', Texto::normalizar((string) $record->name)))->filter()->take(2)->map(fn (string $p) => $p[0])->implode('');

        return 'data:image/svg+xml;base64,'.base64_encode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="'.e(Apariencia::colores()['primario']).'"/><text x="32" y="41" font-family="sans-serif" font-size="25" fill="#fff" text-anchor="middle">'.$letras.'</text></svg>');
    }
}
