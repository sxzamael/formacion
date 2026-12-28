<?php

namespace App\Filament\Resources;

use App\Enums\RolUsuario;
use App\Filament\Concerns\SoloDireccion;
use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\UserResource\Pages\AdministrarUser;
use App\Models\CoordinacionZona;
use App\Models\User;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

/** Cuentas de usuario, su rol y su coordinación de zona. Solo Dirección. Una cuenta inactiva o sin rol no entra al panel. */
class UserResource extends Resource
{
    use SoloDireccion;
    use SoloMayusculaInicial;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'usuario';

    protected static ?string $pluralModelLabel = 'usuarios';

    protected static ?string $slug = 'usuarios';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(255),
            TextInput::make('email')->label('Correo')->email()->required()->maxLength(255)->unique(ignoreRecord: true),
            Select::make('rol')->options(RolUsuario::class)->required()->live()
                ->disabled(fn (?User $record) => $record && ($record->is(auth()->user()) || $record->hasRole(User::superAdmin()))),
            Select::make('coordinacion_zona_id')->label('Coordinación de zona')->options(fn () => CoordinacionZona::opciones())
                ->required(fn (Get $get) => ! in_array($get('rol'), [RolUsuario::Direccion, RolUsuario::Direccion->value], true)),
            Select::make('figura_id')->label('Figura en el padrón')->relationship('figura', 'nombre_completo')->searchable(['nombre_completo', 'rfc'])->helperText('De aquí sale el RFC del formador para el RAF.'),
            TextInput::make('password')->label('Contraseña')->password()->revealable()->rule(Password::default())->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn (?string $state) => filled($state))->helperText(fn (string $operation) => $operation === 'edit' ? 'Déjala vacía para conservar la actual.' : 'La persona podrá cambiarla en Configuración → Seguridad.'),
            Toggle::make('activo')->label('Puede entrar')->default(true)->disabled(fn (?User $record) => $record?->is(auth()->user()) ?? false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->label('Nombre')->searchable()->sortable(),
            TextColumn::make('email')->label('Correo')->searchable(),
            TextColumn::make('rol')->badge()->placeholder('Sin rol: no entra al panel'),
            TextColumn::make('zona.nombre')->label('Zona')->placeholder('Todo el estado'),
            TextColumn::make('figura.rfc')->label('RFC')->placeholder('Sin vincular'),
            TextColumn::make('activo')->label('Acceso')->badge()->formatStateUsing(fn ($state) => $state ? 'Activo' : 'Bloqueado')->color(fn ($state) => $state ? 'success' : 'gray'),
        ])->recordActions([
            EditAction::make()->mutateRecordDataUsing(fn (array $data, User $record) => $data + ['rol' => $record->rol?->value])->using(fn (User $record, array $data) => static::guardar($data, $record)),
        ]);
    }

    /** @param  array<string, mixed>  $data */
    public static function guardar(array $data, ?User $usuario = null): User
    {
        $rol = Arr::pull($data, 'rol');
        $usuario ??= new User;
        $usuario->fill($data);
        if (! $usuario->exists) {
            $usuario->forceFill(['email_verified_at' => now()]); // la cuenta la da de alta la Dirección
        }
        $usuario->save();
        if ($rol) {
            $usuario->asignarRol($rol instanceof RolUsuario ? $rol : RolUsuario::from($rol));
        }

        return $usuario;
    }

    public static function getPages(): array
    {
        return ['index' => AdministrarUser::route('/')];
    }
}
