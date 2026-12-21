<?php

namespace App\Providers;

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Carbon\CarbonImmutable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureAuthorization();
        $this->configureSeguimiento();
    }

    /**
     * Ajustes del módulo de seguimiento a la formación.
     */
    protected function configureSeguimiento(): void
    {
        // Miles con coma, como en México
        Table::configureUsing(fn (Table $table) => $table->defaultNumberLocale('es_MX'));

        // Livewire limita las cargas a 12 MB y el libro BD FORMACIÓN pesa 19
        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:40960']]);
    }

    /**
     * Register the Shield-generated policies for the Filament resources' models.
     */
    protected function configureAuthorization(): void
    {
        FilamentShield::enforcePolicies();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
