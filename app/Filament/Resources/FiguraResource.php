<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\SoloMayusculaInicial;
use App\Filament\Resources\FiguraResource\Pages;
use App\Filament\Resources\FiguraResource\RelationManagers;
use App\Models\Anotacion;
use App\Models\CoordinacionZona;
use App\Models\Curso;
use App\Models\Figura;
use App\Models\FiguraPaef;
use App\Models\Jornada;
use App\Models\Paef;
use App\Models\RolOperativo;
use App\Models\TemaPaef;
use App\Models\User;
use App\Services\CorreoFiguras;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

/** Padrón de figuras educativas con su estatus de formación del año, perfil, anotaciones, historial del RAF y constancias. Cada quien ve su zona. */
class FiguraResource extends Resource
{
    use SoloMayusculaInicial;

    protected static ?string $model = Figura::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Operación';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'figura educativa';

    protected static ?string $pluralModelLabel = 'figuras educativas';

    protected static ?string $recordTitleAttribute = 'nombre_completo';

    protected static ?string $slug = 'figuras';

    public static function ejercicio(): int
    {
        return Paef::vigente()?->ejercicio ?? (int) now()->year;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('zona', 'rolOperativo.figuraPaef', 'formador')->conEstatus(static::ejercicio());
    }

    /** Lo que llega de SASA no se edita aquí: se corrige en SASA y se vuelve a sincronizar. */
    protected static function deSasa(): \Closure
    {
        return fn (?Figura $record): bool => $record?->origen === 'sasa';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Datos generales')->columns(3)->columnSpanFull()
                ->description(fn (?Figura $record) => $record?->origen === 'sasa' ? 'Estos datos vienen de SASA y se actualizan solos.' : null)->schema([
                    TextInput::make('rfc')->label('RFC')->required()->length(13)->regex('/^[A-Za-zÑñ&]{4}\d{6}[A-Za-z0-9]{3}$/u')
                        ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule) => $rule)->disabledOn('edit')->dehydrated(fn (string $operation) => $operation === 'create'),
                    TextInput::make('curp')->label('CURP')->length(18)->disabled(static::deSasa()),
                    Toggle::make('activa')->label('Activa')->default(true)->inline(false)->disabled(static::deSasa()),
                    TextInput::make('nombre')->label('Nombre(s)')->required()->maxLength(120)->disabled(static::deSasa()),
                    TextInput::make('paterno')->label('Apellido paterno')->required()->maxLength(80)->disabled(static::deSasa()),
                    TextInput::make('materno')->label('Apellido materno')->maxLength(80)->disabled(static::deSasa()),
                    Select::make('sexo')->options(['H' => 'Hombre', 'M' => 'Mujer'])->disabled(static::deSasa()),
                    DatePicker::make('fecha_nacimiento')->label('Fecha de nacimiento')->maxDate(now())->disabled(static::deSasa()),
                    DatePicker::make('fecha_registro')->label('Alta como figura')->maxDate(now())->disabled(static::deSasa()),
                    Select::make('coordinacion_zona_id')->label('Coordinación de zona')->options(fn () => CoordinacionZona::opciones())->required()
                        ->default(fn () => auth()->user()->coordinacion_zona_id)->visible(fn () => auth()->user()->esDireccion())->disabled(static::deSasa()),
                    Select::make('rol_operativo_id')->label('Rol')->options(fn () => RolOperativo::orderBy('nombre')->pluck('nombre', 'id'))->searchable()->required()->disabled(static::deSasa()),
                    Select::make('formador_id')->label('Formador asignado')->options(fn (Get $get) => User::opcionesFormador($get('coordinacion_zona_id')))->searchable(),
                    TextInput::make('telefono')->label('Teléfono')->tel()->maxLength(60),
                    TextInput::make('email')->label('Correo electrónico')->email()->maxLength(160),
                    TextInput::make('escolaridad')->maxLength(120)->disabled(static::deSasa()),
                ]),
            Section::make('Domicilio y adscripción')->columns(3)->columnSpanFull()->collapsible()
                ->description(fn (?Figura $record) => $record?->origen === 'sasa' ? 'Vienen de SASA: se corrigen allá y se actualizan al importar.' : null)->schema([
                    TextInput::make('domicilio')->label('Calle y número')->maxLength(250)->columnSpan(2)->disabled(static::deSasa()),
                    TextInput::make('colonia')->maxLength(160)->disabled(static::deSasa()),
                    TextInput::make('codigo_postal')->label('Código postal')->maxLength(10)->disabled(static::deSasa()),
                    TextInput::make('localidad')->maxLength(160)->disabled(static::deSasa()),
                    TextInput::make('municipio')->maxLength(120)->disabled(static::deSasa()),
                    TextInput::make('microregion')->label('Microrregión')->maxLength(120)->disabled(static::deSasa()),
                    TextInput::make('unidad_operativa')->label('Unidad operativa')->maxLength(160)->disabled(static::deSasa()),
                    TextInput::make('circulo_estudio')->label('Círculo de estudio')->maxLength(40)->disabled(static::deSasa()),
                    TextInput::make('subproyecto')->maxLength(120)->disabled(static::deSasa()),
                    TextInput::make('dependencia')->maxLength(200)->disabled(static::deSasa()),
                    TextInput::make('tipo_vinculacion')->label('Vinculación')->maxLength(80)->disabled(static::deSasa()),
                ]),
            Section::make('Perfil formativo')->columns(3)->columnSpanFull()->description('Sirve para decidir qué ofrecerle, cuándo y con quién contar para compartir temas.')->schema([
                TextInput::make('area_estudios')->label('Área de estudios o profesión')->maxLength(160),
                TextInput::make('anios_experiencia')->label('Años en educación de adultos')->integer()->minValue(0)->maxValue(70),
                Select::make('nivel_digital')->label('Manejo de tecnología')->options(Figura::NIVEL_DIGITAL),
                Select::make('temasDominio')->label('Temas que domina')->relationship('temasDominio', 'nombre_corto', fn (Builder $query) => $query->where('accion', 'curso')->orderBy('orden'))->multiple()->preload(),
                Toggle::make('interes_replicar')->label('Dispuesta a compartir sus temas con otras figuras')->inline(false),
                TextInput::make('lengua_indigena')->label('Lengua indígena que habla')->maxLength(80),
                CheckboxList::make('niveles_atiende')->label('Niveles que atiende')->options(['alfabetizacion' => 'Alfabetización', 'primaria' => 'Primaria', 'secundaria' => 'Secundaria']),
                CheckboxList::make('modalidad_preferida')->label('Modalidad que prefiere')->options(['presencial' => 'Presencial', 'distancia' => 'A distancia', 'autoformacion' => 'Autoformación']),
                CheckboxList::make('equipamiento')->label('Con qué cuenta')->options(['computadora' => 'Computadora', 'celular' => 'Celular con datos', 'internet' => 'Internet en casa']),
                CheckboxList::make('dias_disponibles')->label('Días disponibles')->options(Figura::DIAS)->columns(2),
                Select::make('horario_preferido')->label('Horario')->options(['matutino' => 'Matutino', 'vespertino' => 'Vespertino', 'nocturno' => 'Nocturno', 'indistinto' => 'Indistinto']),
                CheckboxList::make('certificaciones')->label('Certificaciones CONOCER')->options(['EC0076' => 'EC0076', 'EC0217.01' => 'EC0217.01', 'EC0120.01' => 'EC0120.01', 'EC1454' => 'EC1454', 'EC1455' => 'EC1455'])->columns(2),
                Textarea::make('experiencia')->label('Experiencia relevante')->rows(3)->maxLength(4000)->columnSpanFull(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $accion = ['curso' => 'Curso o taller', 'reunion' => 'Reunión de balance', 'visita' => 'Visita de seguimiento', 'presencial' => 'Sesión presencial'];
        $lista = fn (array $opciones) => fn ($state) => $opciones[$state] ?? $state;

        return $schema->components([
            Section::make('Situación en '.static::ejercicio())->columns(4)->columnSpanFull()->schema([
                TextEntry::make('estatus_formacion')->label('Formación')->badge()->formatStateUsing(fn (string $state) => Figura::ESTATUS[$state])
                    ->color(fn (string $state) => ['sin' => 'danger', 'parcial' => 'warning', 'completo' => 'success'][$state]),
                TextEntry::make('cumplidos')->label('Ya tiene')->state(fn (Figura $record) => collect($record->requisitos)->filter()->keys()->map(fn ($k) => $accion[$k])->all())->badge()->color('success')->placeholder('Nada todavía'),
                TextEntry::make('pendientes')->label('Le falta')->state(fn (Figura $record) => collect($record->requisitos)->reject(fn ($v) => $v)->keys()->map(fn ($k) => $accion[$k])->all())->badge()->color('danger')->placeholder('Nada pendiente'),
                TextEntry::make('conteo')->label('Participaciones')->state(fn (Figura $record) => "{$record->cursos} cursos, {$record->reuniones} reuniones, {$record->visitas} visitas"),
                TextEntry::make('sugerencias')->label('Qué conviene ofrecerle')->columnSpanFull()->listWithLineBreaks()
                    ->state(fn (Figura $record) => collect($record->sugerencias(static::ejercicio()))->map(fn ($s) => $s['tema'].' ('.mb_strtolower($s['motivo']).')')->all())
                    ->placeholder('Sin objetivos, necesidades ni intereses anotados. Agrégalos abajo, en Anotaciones.'),
            ]),
            Section::make('Datos generales')->columns(4)->columnSpanFull()->schema([
                TextEntry::make('rfc')->label('RFC')->copyable(),
                TextEntry::make('curp')->label('CURP')->copyable()->placeholder('Sin dato'),
                TextEntry::make('sexo')->formatStateUsing(fn (?string $state) => ['H' => 'Hombre', 'M' => 'Mujer'][$state] ?? $state)->placeholder('Sin dato'),
                TextEntry::make('fecha_nacimiento')->label('Nacimiento')->placeholder('Sin dato')
                    ->formatStateUsing(fn (Figura $record) => $record->fecha_nacimiento?->format('d/m/Y').' ('.$record->fecha_nacimiento?->age.' años)'),
                TextEntry::make('fecha_registro')->label('Alta como figura')->date('d/m/Y')->placeholder('Sin dato'),
                TextEntry::make('rolOperativo.nombre')->label('Rol')->placeholder('Sin rol'),
                TextEntry::make('zona.nombre')->label('Zona')->placeholder('Sin zona'),
                TextEntry::make('formador.name')->label('Formador asignado')->placeholder('Sin asignar'),
                IconEntry::make('activa')->label('Activa en SASA')->boolean(),
                TextEntry::make('situacion')->label('Estatus en SASA')->placeholder('Sin dato')
                    ->helperText(fn (Figura $record) => $record->motivo_situacion),
                TextEntry::make('estatus_operativo')->label('Estatus operativo')->badge()->placeholder('Sin revisar: se toma SASA')
                    ->formatStateUsing(fn (string $state) => Figura::ESTATUS_OPERATIVO[$state] ?? $state)
                    ->color(fn (string $state) => in_array($state, Figura::NO_DISPONIBLE, true) ? 'danger' : ($state === 'activa' ? 'success' : 'warning'))
                    ->helperText(fn (Figura $record) => $record->estatus_operativo ? trim(($record->estatus_operativo_nota ? $record->estatus_operativo_nota.' · ' : '')
                        .($record->estatusOperativoPor instanceof User ? $record->estatusOperativoPor->name.', ' : '').$record->estatus_operativo_at?->format('d/m/Y')) : null),
                TextEntry::make('telefono')->label('Teléfono')->placeholder('Sin dato')->copyable(),
                TextEntry::make('email')->label('Correo')->placeholder('Sin dato')->copyable(),
                TextEntry::make('hijos')->label('Hijas e hijos')->placeholder('Sin dato'),
            ]),
            Section::make('Domicilio y adscripción')->columns(4)->columnSpanFull()->collapsible()
                ->description(fn (Figura $record) => $record->actualizado_sasa_at ? 'Datos de SASA actualizados el '.$record->actualizado_sasa_at->format('d/m/Y') : null)->schema([
                    TextEntry::make('domicilio')->placeholder('Sin dato')->columnSpan(2),
                    TextEntry::make('colonia')->placeholder('Sin dato'),
                    TextEntry::make('codigo_postal')->label('Código postal')->placeholder('Sin dato'),
                    TextEntry::make('localidad')->placeholder('Sin dato'),
                    TextEntry::make('municipio')->placeholder('Sin dato'),
                    TextEntry::make('microregion')->label('Microrregión')->placeholder('Sin dato'),
                    TextEntry::make('unidad_operativa')->label('Unidad operativa')->placeholder('Sin dato'),
                    TextEntry::make('circulo_estudio')->label('Círculo de estudio')->placeholder('Sin dato')
                        ->formatStateUsing(fn (Figura $record, $state) => $state.($record->situacion_circulo ? " ({$record->situacion_circulo})" : '')),
                    TextEntry::make('educandos_circulo')->label('Educandos en el círculo')->placeholder('Sin dato'),
                    TextEntry::make('subproyecto')->placeholder('Sin dato'),
                    TextEntry::make('dependencia')->placeholder('Sin dato'),
                    TextEntry::make('tipo_vinculacion')->label('Vinculación')->placeholder('Sin dato'),
                    TextEntry::make('fecha_rol')->label('En el rol desde')->date('d/m/Y')->placeholder('Sin dato'),
                    TextEntry::make('motivo_situacion')->label('Motivo del estatus')->placeholder('Sin dato'),
                    TextEntry::make('escolaridad')->placeholder('Sin dato'),
                ]),
            Section::make('Perfil formativo')->columns(4)->columnSpanFull()->collapsible()->schema([
                TextEntry::make('area_estudios')->label('Área de estudios')->placeholder('Sin capturar'),
                TextEntry::make('anios_experiencia')->label('Años de experiencia')->placeholder('Sin capturar'),
                TextEntry::make('nivel_digital')->label('Manejo de tecnología')->formatStateUsing($lista(Figura::NIVEL_DIGITAL))->placeholder('Sin capturar'),
                TextEntry::make('temasDominio.nombre_corto')->label('Temas que domina')->badge()->placeholder('Sin capturar'),
                TextEntry::make('modalidad_preferida')->label('Modalidad que prefiere')->badge()->formatStateUsing($lista(['presencial' => 'Presencial', 'distancia' => 'A distancia', 'autoformacion' => 'Autoformación']))->placeholder('Sin capturar'),
                TextEntry::make('dias_disponibles')->label('Días disponibles')->badge()->formatStateUsing($lista(Figura::DIAS))->placeholder('Sin capturar'),
                TextEntry::make('horario_preferido')->label('Horario')->placeholder('Sin capturar'),
                TextEntry::make('certificaciones')->label('Certificaciones')->badge()->placeholder('Ninguna'),
                TextEntry::make('experiencia')->columnSpanFull()->placeholder('Sin capturar'),
            ]),
            Section::make('Registro completo de SASA')->columnSpanFull()->collapsed()->visible(fn (Figura $record) => auth()->user()->esDireccion() && $record->datos_sasa)
                ->schema([KeyValueEntry::make('datos_sasa')->hiddenLabel()->keyLabel('Campo')->valueLabel('Valor')]),
        ]);
    }

    /**
     * Campos del correo personalizado; los comparten la lista de figuras, la ficha y «Figuras sin participación».
     *
     * @param  array<string, string>  $camposExtra  más campos que se pueden usar, como {jornada}
     * @return list<Field>
     */
    public static function camposCorreo(array $camposExtra = []): array
    {
        $campos = collect([...CorreoFiguras::CAMPOS, ...$camposExtra])->map(fn ($desc, $campo) => "{$campo} {$desc}")->implode(' · ');

        return [
            TextInput::make('asunto')->required()->maxLength(200)->placeholder('Invitación al taller de {zona}'),
            Textarea::make('mensaje')->required()->rows(9)->maxLength(5000)
                ->placeholder("Hola, {nombre}:\n\nTe invitamos a…\n\nSaludos,\n{formador}")
                ->helperText("Puedes usar estos campos y se cambian por los datos de cada figura: {$campos}. Deja una línea en blanco entre párrafos."),
            Toggle::make('prueba')->label('Solo enviarme una prueba a mí')->helperText('Te llega a tu correo con los datos de la primera figura, para revisar cómo se ve.'),
        ];
    }

    /**
     * Envía el correo (o la prueba al usuario) y avisa cuántos salieron.
     *
     * @param  iterable<Figura>  $figuras
     * @param  array<string, mixed>  $data  asunto, mensaje y prueba, tal como llegan del formulario
     * @param  callable(Figura): array<string, string>|null  $extra
     * @param  array{imagen?: string|null, color?: string|null, enlace?: string|null, texto_enlace?: string|null}  $opciones
     */
    public static function enviarCorreo(iterable $figuras, array $data, ?callable $extra = null, array $opciones = [], string $motivo = 'Correo a figuras'): void
    {
        $figuras = Collection::make($figuras);
        $asunto = is_string($data['asunto'] ?? null) ? $data['asunto'] : '';
        $mensaje = is_string($data['mensaje'] ?? null) ? $data['mensaje'] : '';
        if ($data['prueba'] ?? false) {
            $usuario = auth()->user();
            $muestra = $figuras->first(fn (Figura $f) => $f->activa) ?? $figuras->first();
            if (! $muestra instanceof Figura || ! CorreoFiguras::tieneCorreo(new Figura(['email' => $usuario->email, 'activa' => true]))) {
                Notification::make()->warning()->title('No se pudo enviar la prueba')->body('Tu cuenta no tiene un correo válido o no hay figuras seleccionadas.')->send();

                return;
            }
            $prueba = $muestra->replicate()->fill(['email' => $usuario->email, 'activa' => true, 'estatus_operativo' => null]);
            $prueba->setRelations($muestra->getRelations());
            CorreoFiguras::enviar([$prueba], '[Prueba] '.$asunto, $mensaje, $extra, $opciones, 'Prueba de correo');
            Notification::make()->success()->title('Prueba enviada a '.$usuario->email)->body('Con los datos de '.$muestra->nombre_completo.'.')->send();

            return;
        }

        $cuenta = CorreoFiguras::enviar($figuras->loadMissing('zona', 'rolOperativo.figuraPaef', 'formador'), $asunto, $mensaje, $extra, $opciones, $motivo);
        Notification::make()->{$cuenta['enviados'] ? 'success' : 'warning'}()
            ->title($cuenta['enviados'] ? "{$cuenta['enviados']} correos en cola de envío" : 'No se envió ningún correo')
            ->body($cuenta['sin_correo'] ? "{$cuenta['sin_correo']} figuras no tienen un correo válido o están inactivas." : null)->send();
    }

    /**
     * Campos para registrar el estatus operativo; los comparten la ficha, la lista y la acción masiva.
     *
     * @return list<Field>
     */
    public static function camposEstatusOperativo(): array
    {
        return [
            Select::make('estatus_operativo')->label('Estatus operativo')->options(Figura::ESTATUS_OPERATIVO)->placeholder('Sin revisar: se toma lo que dice SASA')->live(),
            Textarea::make('estatus_operativo_nota')->label('Comentario')->rows(3)->maxLength(500)
                ->required(fn (Get $get) => in_array($get('estatus_operativo'), Figura::NO_DISPONIBLE, true))
                ->helperText(fn (Get $get) => in_array($get('estatus_operativo'), Figura::NO_DISPONIBLE, true)
                    ? 'Explica qué pasa (por ejemplo, desde cuándo no asiste). Mientras tenga este estatus no se le programa, invita ni propone; su historial se conserva. Al importar SASA con la baja, el estatus se limpia solo.'
                    : 'Opcional.'),
        ];
    }

    /**
     * Guarda el estatus operativo de una o varias figuras con quién y cuándo lo puso.
     *
     * @param  iterable<Figura>  $figuras
     * @param  array<string, mixed>  $data
     */
    public static function guardarEstatusOperativo(iterable $figuras, array $data): int
    {
        $estatus = is_string($data['estatus_operativo'] ?? null) && isset(Figura::ESTATUS_OPERATIVO[$data['estatus_operativo']]) ? $data['estatus_operativo'] : null;
        $nota = is_string($data['estatus_operativo_nota'] ?? null) && trim($data['estatus_operativo_nota']) !== '' ? trim($data['estatus_operativo_nota']) : null;
        $n = 0;
        foreach ($figuras as $figura) {
            $figura->update(['estatus_operativo' => $estatus, 'estatus_operativo_nota' => $nota, 'estatus_operativo_at' => now(), 'estatus_operativo_por' => auth()->id()]);
            if (in_array($estatus, Figura::NO_DISPONIBLE, true)) {
                Figura::retirarDeEventosFuturos([$figura->id]);
            }
            $n++;
        }

        return $n;
    }

    /** Acción de un renglón o de la ficha: «Estatus operativo». */
    public static function accionEstatusOperativo(): Action
    {
        return Action::make('estatus')->label('Estatus operativo')->icon(Heroicon::OutlinedClipboardDocumentCheck)->color('gray')->authorize('update')
            ->modalHeading(fn (Figura $record) => 'Estatus operativo de '.$record->nombre_completo)
            ->modalDescription(fn (Figura $record) => 'En SASA: '.($record->situacion ?: ($record->activa ? 'activa' : 'inactiva')).'. Registra aquí lo que sabes de la figura cuando no coincide con SASA.')
            ->fillForm(fn (Figura $record) => $record->only(['estatus_operativo', 'estatus_operativo_nota']))
            ->schema(static::camposEstatusOperativo())->modalSubmitActionLabel('Guardar')
            ->action(function (Figura $record, array $data): void {
                static::guardarEstatusOperativo([$record], $data);
                Notification::make()->success()->title('Estatus operativo guardado')->send();
            });
    }

    /** Acción masiva «Enviar correo» para cualquier tabla de figuras. */
    public static function accionCorreo(): BulkAction
    {
        return BulkAction::make('correo')->label('Enviar correo')->icon(Heroicon::OutlinedEnvelope)
            ->modalHeading('Enviar correo personalizado')
            ->modalDescription(fn (Collection $records) => 'Se enviará a '.$records->whereInstanceOf(Figura::class)->filter(fn (Figura $f) => $f->estaDisponible() && CorreoFiguras::tieneCorreo($f))->count()." de {$records->count()} figuras seleccionadas: las activas con correo válido (no las que tienen baja por tramitar o sin actividad). Si responden, la respuesta te llega a ti.")
            ->schema(static::camposCorreo())->modalSubmitActionLabel('Enviar')
            ->action(fn (Collection $records, array $data) => static::enviarCorreo($records->whereInstanceOf(Figura::class), $data))->deselectRecordsAfterCompletion();
    }

    /**
     * Acción masiva «Invitar a la jornada»: la invitación de la jornada abierta solo a las figuras elegidas.
     * La usa quien tiene la lista de su zona (formadores y coordinaciones) para invitar a quien quiera.
     */
    public static function accionInvitarJornada(): BulkAction
    {
        return BulkAction::make('invitarJornada')->label('Invitar a la jornada')->icon(Heroicon::OutlinedGlobeAlt)
            ->visible(fn () => Jornada::abierta() !== null)
            ->modalHeading(fn () => 'Invitar a la '.Jornada::abierta()?->nombre)
            ->modalDescription(fn (Collection $records) => 'Se enviará a '.$records->whereInstanceOf(Figura::class)->filter(fn (Figura $f) => $f->estaDisponible() && CorreoFiguras::tieneCorreo($f))->count()." de {$records->count()} figuras seleccionadas: las activas con correo válido. Cada una recibe el texto de su coordinación de zona.")
            ->fillForm(fn () => ['asunto' => Jornada::abierta()?->invitacion_asunto ?: Jornada::ASUNTO, 'mensaje' => Jornada::abierta()?->invitacion_mensaje ?: Jornada::MENSAJE])
            ->schema(static::camposCorreo(Jornada::CAMPOS_INVITACION))->modalSubmitActionLabel('Enviar invitaciones')->modalWidth(Width::FourExtraLarge)
            ->action(function (Collection $records, array $data): void {
                $jornada = Jornada::abierta()?->load('cursos');
                if (! $jornada) {
                    Notification::make()->warning()->title('La inscripción a la jornada ya cerró')->send();

                    return;
                }
                static::enviarCorreo($records->whereInstanceOf(Figura::class), $data, fn (Figura $f) => $jornada->camposInvitacion($f), $jornada->opcionesCorreo(), "Invitación a {$jornada->nombre}");
            })->deselectRecordsAfterCompletion();
    }

    /** Acción masiva «Ver contactos»: teléfonos y correos de las figuras elegidas, para copiarlos. */
    public static function accionContactos(): BulkAction
    {
        return BulkAction::make('contactos')->label('Ver contactos')->icon(Heroicon::OutlinedPhone)->color('gray')
            ->modalHeading('Datos de contacto')->modalSubmitAction(false)->modalCancelActionLabel('Cerrar')
            ->modalContent(fn (Collection $records) => view('filament.partes.contactos-figuras', ['figuras' => $records->loadMissing('zona')->sortBy('nombre_completo')]))
            ->action(fn () => null);
    }

    /** Campos de una anotación; los comparten la lista, la ficha y las acciones masivas. */
    public static function camposAnotacion(): array
    {
        return [
            Select::make('tipo')->options(Anotacion::TIPOS)->required()->live()->default('no_participo'),
            Select::make('motivo')->options(Anotacion::MOTIVOS)->visible(fn (Get $get) => $get('tipo') === 'no_participo')->required(fn (Get $get) => $get('tipo') === 'no_participo'),
            Select::make('tema_paef_id')->label('Tema')->options(fn () => TemaPaef::opciones())->searchable()
                ->visible(fn (Get $get) => $get('tipo') !== 'nota')->required(fn (Get $get) => in_array($get('tipo'), ['objetivo', 'necesidad', 'interes'], true) && blank($get('curso_id')))->live(),
            Select::make('curso_id')->label('Curso en línea (si aplica)')->options(fn () => Curso::orderBy('orden')->pluck('nombre', 'id'))->live()
                ->visible(fn (Get $get) => in_array($get('tipo'), ['objetivo', 'necesidad', 'interes'], true)),
            DatePicker::make('para_fecha')->label('Para cuándo')->visible(fn (Get $get) => $get('tipo') === 'objetivo'),
            Textarea::make('texto')->label('Comentario')->rows(3)->maxLength(2000)->required(fn (Get $get) => $get('tipo') === 'nota' || $get('motivo') === 'otro'),
        ];
    }

    public static function table(Table $table): Table
    {
        $zona = fn () => auth()->user()->esDireccion();

        return $table
            ->columns([
                TextColumn::make('nombre_completo')->label('Nombre')->searchable()->sortable()->wrap()->description(fn (Figura $r) => $r->rfc),
                TextColumn::make('rfc')->label('RFC')->searchable()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('rolOperativo.figuraPaef.nombre')->label('Rol PAEF')->wrap()->toggleable()->placeholder('Sin rol'),
                TextColumn::make('zona.nombre')->label('Zona')->sortable(query: fn (Builder $query, string $direction) => $query->orderBy('coordinacion_zona_id', $direction))->visible($zona)->placeholder('—'),
                TextColumn::make('formador.name')->label('Formador')->placeholder('Sin asignar')->toggleable(),
                TextColumn::make('estatus_formacion')->label('Formación')->badge()->formatStateUsing(fn (string $state) => Figura::ESTATUS[$state])
                    ->color(fn (string $state) => ['sin' => 'danger', 'parcial' => 'warning', 'completo' => 'success'][$state]),
                TextColumn::make('cursos')->label('Cursos')->sortable()->alignEnd(),
                TextColumn::make('reuniones')->label('Reuniones')->sortable()->alignEnd(),
                TextColumn::make('visitas')->label('Visitas')->sortable()->alignEnd(),
                TextColumn::make('presenciales')->label('Presenciales')->sortable()->alignEnd()->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('situacion')->label('Estatus SASA')->toggleable(isToggledHiddenByDefault: true)->placeholder('—'),
                TextColumn::make('estatus_operativo')->label('Estatus operativo')->badge()->toggleable()->placeholder('Sin revisar')
                    ->formatStateUsing(fn (string $state) => Figura::ESTATUS_OPERATIVO[$state] ?? $state)
                    ->color(fn (string $state) => in_array($state, Figura::NO_DISPONIBLE, true) ? 'danger' : ($state === 'activa' ? 'success' : 'warning'))
                    ->tooltip(fn (Figura $record) => $record->estatus_operativo_nota),
            ])
            ->defaultSort('nombre_completo')
            ->filters([
                TernaryFilter::make('activa')->label('Activa en SASA')->default(true),
                SelectFilter::make('estatus_operativo')->label('Estatus operativo')->options(['sin' => 'Sin revisar'] + Figura::ESTATUS_OPERATIVO)
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $q, string $v) => $v === 'sin' ? $q->whereNull('estatus_operativo') : $q->where('estatus_operativo', $v))),
                SelectFilter::make('coordinacion_zona_id')->label('Zona')->options(fn () => CoordinacionZona::opciones())->visible($zona),
                SelectFilter::make('figura_paef')->label('Rol PAEF')->options(fn () => FiguraPaef::orderBy('orden')->pluck('nombre', 'id'))
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'], fn ($q, $v) => $q->whereHas('rolOperativo', fn ($r) => $r->where('figura_paef_id', $v)))),
                SelectFilter::make('falta')->label('Le falta')->options(['curso' => 'Curso o taller', 'reunion' => 'Reunión de balance', 'visita' => 'Visita de seguimiento', 'nada' => 'Cualquier participación'])
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'], fn ($q, $v) => $q->whereDoesntHave('participaciones', fn ($p) => $p->whereHas('evento',
                        fn ($e) => $e->where('ejercicio', static::ejercicio())->when($v !== 'nada', fn ($x) => $x->whereHas('tema', fn ($t) => $t->where('accion', $v))))))),
                SelectFilter::make('sin_tema')->label('No ha tomado el tema')->options(fn () => TemaPaef::opciones())->searchable()
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'], fn ($q, $v) => $q->whereDoesntHave('participaciones', fn ($p) => $p->whereHas('evento', fn ($e) => $e->where('ejercicio', static::ejercicio())->where('tema_paef_id', $v))))),
                SelectFilter::make('anotada')->label('Tiene anotado')->options(Anotacion::TIPOS)
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'], fn ($q, $v) => $q->whereHas('anotaciones', fn ($a) => $a->where('tipo', $v)->where('atendida', false)))),
                Filter::make('mias')->label('Solo mis figuras asignadas')->toggle()->query(fn (Builder $query) => $query->where('formador_id', auth()->id())),
            ])
            ->recordActions([
                static::accionEstatusOperativo()->iconButton()->tooltip('Estatus operativo'),
                Action::make('anotar')->label('Anotar')->icon(Heroicon::OutlinedPencilSquare)->modalHeading(fn (Figura $record) => 'Anotar sobre '.$record->nombre_completo)
                    ->authorize('update')->schema(static::camposAnotacion())->modalSubmitActionLabel('Guardar')
                    ->action(function (Figura $record, array $data): void {
                        $record->anotaciones()->create($data);
                        Notification::make()->success()->title('Anotación guardada')->send();
                    }),
                EditAction::make()->label('Perfil'),
            ])
            ->recordUrl(fn (Figura $record) => static::getUrl('view', ['record' => $record]))
            ->toolbarActions([BulkActionGroup::make([
                static::accionCorreo(),
                static::accionInvitarJornada(),
                static::accionContactos(),
                BulkAction::make('estatus')->label('Estatus operativo')->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->schema(static::camposEstatusOperativo())->modalSubmitActionLabel('Guardar')
                    ->action(function (Collection $records, array $data): void {
                        $n = static::guardarEstatusOperativo($records->whereInstanceOf(Figura::class)->filter(fn (Figura $f) => auth()->user()->can('update', $f)), $data);
                        Notification::make()->success()->title("Estatus operativo guardado en {$n} figuras")->send();
                    })->deselectRecordsAfterCompletion(),
                BulkAction::make('asignar')->label('Asignar formador')->icon(Heroicon::OutlinedAcademicCap)
                    ->schema([Select::make('formador_id')->label('Formador')->options(fn () => User::opcionesFormador())->required()])
                    ->action(function (Collection $records, array $data): void {
                        Figura::whereKey($records->modelKeys())->update(['formador_id' => $data['formador_id']]);
                        Notification::make()->success()->title($records->count().' figuras asignadas')->send();
                    })->deselectRecordsAfterCompletion(),
                BulkAction::make('objetivo')->label('Marcar como objetivo')->icon(Heroicon::OutlinedFlag)
                    ->schema([Select::make('tema_paef_id')->label('Tema por ofrecer')->options(fn () => TemaPaef::opciones())->searchable()->required(), DatePicker::make('para_fecha')->label('Para cuándo'),
                        Textarea::make('texto')->label('Comentario')->rows(2)->maxLength(2000)])
                    ->action(function (Collection $records, array $data): void {
                        foreach ($records as $f) {
                            $f->anotaciones()->updateOrCreate(['tipo' => 'objetivo', 'tema_paef_id' => $data['tema_paef_id'], 'atendida' => false], ['para_fecha' => $data['para_fecha'], 'texto' => $data['texto']]);
                        }
                        Notification::make()->success()->title($records->count().' figuras marcadas como objetivo')->send();
                    })->deselectRecordsAfterCompletion(),
                BulkAction::make('baja')->label('Marcar como inactivas')->icon(Heroicon::OutlinedUserMinus)->color('danger')->requiresConfirmation()
                    ->visible(fn () => ! auth()->user()->esFormador())
                    ->modalDescription('Dejan de contar en el padrón y salen de los eventos programados que aún no ocurren. Su historial se conserva. Las de SASA solo cambian al importar SASA.')
                    ->action(function (Collection $records): void {
                        $ids = $records->whereInstanceOf(Figura::class)->filter(fn (Figura $f) => $f->activa && $f->origen !== 'sasa')->map(fn (Figura $f) => $f->id)->values()->all();
                        Figura::whereKey($ids)->update(['activa' => false]);
                        Figura::retirarDeEventosFuturos($ids);
                        Notification::make()->success()->title(count($ids).' figuras marcadas como inactivas')->send();
                    })->deselectRecordsAfterCompletion(),
            ])]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\AnotacionesRelationManager::class, RelationManagers\HistorialRelationManager::class, RelationManagers\ConstanciasRelationManager::class, RelationManagers\SeguimientosRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListFiguras::route('/'), 'create' => Pages\CreateFigura::route('/nueva'), 'view' => Pages\ViewFigura::route('/{record}'), 'edit' => Pages\EditFigura::route('/{record}/perfil')];
    }
}
