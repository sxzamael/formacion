<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\SoloDireccion;
use App\Models\Apariencia as ModeloApariencia;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Colores, logotipos e institución del sistema. Un solo registro: si no existe, se usan los del INEEA Morelos.
 *
 * @property-read Schema $form
 */
class Apariencia extends Page
{
    use SoloDireccion;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|UnitEnum|null $navigationGroup = 'Administración';

    protected static ?int $navigationSort = 20;

    protected static ?string $title = 'Apariencia';

    protected static ?string $slug = 'apariencia';

    protected string $view = 'filament.pages.apariencia';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(ModeloApariencia::colores() + ModeloApariencia::identidadGuardada());
    }

    /** Formatos de imagen que se aceptan; SVG no, porque puede llevar código. */
    private const IMAGENES = ['image/png', 'image/jpeg', 'image/webp'];

    private static function color(string $campo, string $ayuda): ColorPicker
    {
        return ColorPicker::make($campo)->label(ModeloApariencia::COLORES[$campo])->required()->regex('/^#[0-9A-Fa-f]{6}$/')->live()->helperText($ayuda);
    }

    /**
     * Lo que hay en el formulario, con los institucionales donde todavía no hay un color válido.
     *
     * @return array<string, string|bool>
     */
    private static function muestra(Get $get): array
    {
        $colores = ModeloApariencia::INSTITUCIONAL;
        foreach (array_keys(ModeloApariencia::COLORES) as $campo) {
            $valor = $get($campo);
            if (is_string($valor) && ModeloApariencia::esColor($valor)) {
                $colores[$campo] = $valor;
            }
        }

        return ['alto_contraste' => (bool) $get('alto_contraste'), 'daltonismo' => (bool) $get('daltonismo')] + $colores;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([
                Grid::make(['default' => 1, 'xl' => 3])->schema([
                    Grid::make(1)->columnSpan(['xl' => 2])->schema([
                        Section::make('Juegos de colores')->key('juegos')->compact()
                            ->description('Parte de uno y ajusta lo que necesites. «Alto contraste» usa los mismos tonos institucionales, más oscuros, con dorado brillante y colores de estado que se distinguen con daltonismo.')
                            ->footerActions([
                                Action::make('institucional')->label('Institucional')->color('gray')->action(fn () => $this->usarJuego(ModeloApariencia::INSTITUCIONAL)),
                                Action::make('altoContraste')->label('Alto contraste')->color('gray')->icon(Heroicon::OutlinedEye)->action(fn () => $this->usarJuego(ModeloApariencia::ALTO_CONTRASTE)),
                            ]),
                        Section::make('Botones y textos')->columns(2)->schema([
                            self::color('boton', 'Fondo de los botones principales (Guardar, Crear…).'),
                            self::color('boton_texto', 'Letra de esos botones. Blanco sobre un color oscuro es lo que más se lee.'),
                            self::color('texto', 'Letra de tablas, formularios y títulos.'),
                            self::color('primario', 'Enlaces, pestañas y elementos seleccionados.'),
                            self::color('encabezado', 'Títulos de las secciones, como «Botones y textos» o «Datos generales».'),
                            Toggle::make('alto_contraste')->label('Textos secundarios más oscuros')->live()
                                ->helperText('Descripciones, ayudas y textos grises se oscurecen para leerse mejor.'),
                            Toggle::make('daltonismo')->label('Colores de estado aptos para daltonismo')->live()
                                ->helperText('Cumplido en azul, en riesgo en amarillo y con rezago en naranja, en lugar de verde y rojo.'),
                        ]),
                        Section::make('Logotipos e institución')->columns(2)
                            ->description('Si cambia la imagen institucional o el sistema se usa en otro estado. Vacío, se usa el del INEEA Morelos.')
                            ->schema([
                                FileUpload::make('logo')->label('Logotipo horizontal')->image()->acceptedFileTypes(self::IMAGENES)
                                    ->disk('public')->directory('apariencia')->visibility('public')->maxSize(2048)
                                    ->helperText('PNG, JPG o WebP, hasta 2 MB; mejor con fondo transparente. Va en el menú, el inicio de sesión y la página de la jornada. Con letra clara en el menú se muestra en blanco.'),
                                FileUpload::make('icono')->label('Ícono de la pestaña (favicon)')->image()->acceptedFileTypes([...self::IMAGENES, 'image/x-icon', 'image/vnd.microsoft.icon'])
                                    ->disk('public')->directory('apariencia')->visibility('public')->maxSize(512)->imageEditor()->imageEditorAspectRatioOptions(['1:1'])
                                    ->helperText('Imagen cuadrada (por ejemplo 512 × 512), hasta 512 KB. Se ve en la pestaña del navegador y al guardar el sitio en el celular.'),
                                TextInput::make('institucion')->label('Nombre de la institución')->maxLength(200)->placeholder(ModeloApariencia::IDENTIDAD['institucion'])
                                    ->helperText('Encabeza las listas de asistencia y la presentación de la reunión de balance.'),
                                TextInput::make('entidad')->label('Estado')->maxLength(80)->placeholder(ModeloApariencia::IDENTIDAD['entidad'])
                                    ->helperText('Para «Estado de …» en reportes, filtros y descargas.'),
                                TextInput::make('cargo_elabora')->label('Cargo de quien elabora el reporte de avances')->maxLength(150)->placeholder(ModeloApariencia::IDENTIDAD['cargo_elabora'])
                                    ->helperText('Va bajo la firma «Elaboró». En cada reporte se puede cambiar.'),
                                TextInput::make('cargo_autoriza')->label('Cargo de quien autoriza el reporte de avances')->maxLength(150)->placeholder(ModeloApariencia::IDENTIDAD['cargo_autoriza'])
                                    ->helperText('Va bajo la firma «Autorizó». En cada reporte se puede cambiar.'),
                            ]),
                        Section::make('Menú y fondo')->columns(2)->schema([
                            self::color('menu', 'Barra superior y menú lateral. Si es oscuro, el logotipo se pone en blanco.'),
                            self::color('menu_texto', 'Letra del menú.'),
                            self::color('acento', 'Títulos de grupo del menú, elemento activo y detalles. Un dorado más brillante resalta más.'),
                            self::color('fondo', 'Detrás de tablas y tarjetas; conviene un tono claro.'),
                        ]),
                    ]),
                    Section::make('Vista previa')->columnSpan(1)->schema([
                        View::make('filament.partes.muestra-apariencia')->viewData(fn (Get $get): array => ['c' => self::muestra($get)]),
                    ]),
                ]),
            ])->livewireSubmitHandler('guardar')->footer([
                Actions::make([
                    Action::make('guardar')->label('Guardar apariencia')->submit('guardar'),
                ]),
            ]),
        ])->statePath('data');
    }

    /**
     * Cambia solo los colores: los logotipos y la institución que ya estén en el formulario se quedan.
     *
     * @param  array<string, string|bool>  $juego
     */
    private function usarJuego(array $juego): void
    {
        $this->data = $juego + ($this->data ?? []);
    }

    public function guardar(): void
    {
        $datos = $this->form->getState();
        $problemas = ModeloApariencia::problemas($datos);
        if ($problemas !== []) {
            throw ValidationException::withMessages(collect($problemas)->mapWithKeys(fn (string $m, string $campo) => ["data.{$campo}" => $m])->all());
        }

        $colores = array_map(fn (mixed $v) => is_string($v) ? strtoupper($v) : (bool) $v, array_intersect_key($datos, ModeloApariencia::INSTITUCIONAL));
        $identidad = array_map(fn (mixed $v): ?string => filled($v) ? trim((string) $v) : null, array_intersect_key($datos, ModeloApariencia::IDENTIDAD));
        $anterior = ModeloApariencia::identidadGuardada();
        ModeloApariencia::query()->updateOrCreate(['id' => 1], $colores + $identidad + ['user_id' => auth()->id()]);
        // La imagen que se reemplazó o quitó ya no se usa en ningún lado
        foreach (['logo', 'icono'] as $campo) {
            if ($anterior[$campo] !== null && $anterior[$campo] !== $identidad[$campo]) {
                Storage::disk('public')->delete($anterior[$campo]);
            }
        }
        Notification::make()->success()->title('Apariencia guardada')->send();
        $this->redirect(static::getUrl());
    }
}
