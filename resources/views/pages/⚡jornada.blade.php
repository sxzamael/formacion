<?php

use App\Models\Curso;
use App\Models\Figura;
use App\Models\Jornada;
use App\Models\JornadaInscripcion;
use App\Services\InscripcionJornada;
use Flux\Flux;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::jornada')] #[Title('Jornada de formación en línea')] class extends Component {
    /** Intentos fallidos por IP antes de esperar, para que no se pueda adivinar quién está en el padrón. */
    public const INTENTOS = 10;

    public string $rfc = '';

    public string $curp = '';

    #[Locked]
    public ?int $figuraId = null;

    /** @var array<int, string> curso elegido por lugar (0 = primero que se agrega) */
    public array $seleccion = [];

    public string $correo = '';

    /** Solo para la Dirección: revisar cómo se ve una jornada antes de abrirla (?vista={id}). */
    #[Url]
    public ?int $vista = null;

    #[Computed]
    public function jornada(): ?Jornada
    {
        return Jornada::paraPagina($this->vista);
    }

    #[Computed]
    public function figura(): ?Figura
    {
        return $this->figuraId ? Figura::withoutGlobalScopes()->find($this->figuraId) : null;
    }

    /** @return Collection<int, JornadaInscripcion> */
    #[Computed]
    public function inscripciones(): Collection
    {
        return $this->jornada && $this->figura ? app(InscripcionJornada::class)->inscripciones($this->jornada, $this->figura) : collect();
    }

    /** @return Collection<int, Curso> */
    #[Computed]
    public function disponibles(): Collection
    {
        return $this->jornada && $this->figura ? app(InscripcionJornada::class)->disponibles($this->jornada, $this->figura) : collect();
    }

    public function lugares(): int
    {
        return $this->jornada ? max(0, min($this->jornada->max_cursos - $this->inscripciones->count(), $this->disponibles->count())) : 0;
    }

    public function identificar(): void
    {
        $llave = 'jornada:'.request()->ip();
        if (RateLimiter::tooManyAttempts($llave, self::INTENTOS)) {
            throw ValidationException::withMessages(['rfc' => 'Demasiados intentos. Espera '.ceil(RateLimiter::availableIn($llave) / 60).' min y vuelve a intentar.']);
        }

        $this->validate(['rfc' => ['required', 'string', 'max:13'], 'curp' => ['required', 'string', 'max:18']], [], ['rfc' => 'RFC', 'curp' => 'CURP']);
        $figura = app(InscripcionJornada::class)->identificar($this->rfc, $this->curp);
        if (! $figura) {
            RateLimiter::hit($llave, 600);
            throw ValidationException::withMessages(['rfc' => 'No encontramos una figura activa con esos datos. Revisa tu RFC y tu CURP o pide apoyo a tu persona formadora.']);
        }

        RateLimiter::clear($llave);
        $this->figuraId = $figura->id;
        $this->correo = (string) ($this->inscripciones->last()?->correo ?? $figura->email);
        $this->reset('rfc', 'curp', 'seleccion');
    }

    public function inscribir(): void
    {
        if (! $this->jornada || ! $this->figura) {
            return;
        }

        $cursos = collect($this->seleccion)->take($this->lugares())->filter()->map(fn ($id) => (int) $id)->values()->all();
        if (count($cursos) !== count(array_unique($cursos))) {
            throw ValidationException::withMessages(['cursos' => 'Elegiste el mismo curso dos veces.']);
        }
        app(InscripcionJornada::class)->inscribir($this->jornada, $this->figura, $cursos, $this->correo, 'figura');

        $this->reset('seleccion');
        unset($this->inscripciones, $this->disponibles);
        Flux::toast(variant: 'success', text: 'Quedaste inscrita(o). DSE enviará tu registro a la Dirección Nacional.');
    }

    public function quitar(int $inscripcionId): void
    {
        $inscripcion = $this->inscripciones->firstWhere('id', $inscripcionId);
        if (! $inscripcion) {
            return;
        }

        app(InscripcionJornada::class)->quitar($inscripcion);
        unset($this->inscripciones, $this->disponibles);
        Flux::toast(text: 'Se quitó el curso.');
    }

    public function salir(): void
    {
        $this->reset();
    }
}; ?>

<div class="flex flex-col gap-6">
    @if ($vista && $this->jornada && auth()->user()?->esDireccion())
        <flux:callout variant="warning" icon="eye" :text="'Vista previa para la Dirección. '.($this->jornada->inscripcionAbierta() ? 'La inscripción de esta jornada está abierta.' : 'Esta jornada aún no tiene la inscripción abierta: las figuras no la ven todavía.')" />
    @endif
    @if (! $this->jornada)
        <x-auth-header title="Jornada de formación en línea" description="Por ahora no hay una jornada con inscripción abierta. Pregunta a tu persona formadora por la próxima." />
    @elseif (! $this->figura)
        <div class="flex w-full flex-col items-center gap-1 text-center">
            <span class="text-xs font-semibold tracking-widest text-accent-content uppercase">Jornada de formación en línea</span>
            <flux:heading size="xl" level="1">{{ $this->jornada->nombre }}</flux:heading>
        </div>

        {{-- Plazo de inscripción, lo primero que se ve --}}
        <div class="sf-jornada-plazo flex items-center gap-4 rounded-xl border border-accent/20 bg-accent/10 p-4">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-full bg-accent text-accent-foreground">
                <flux:icon.calendar-days class="size-6" />
            </div>
            <div class="flex min-w-0 flex-col">
                <span class="text-sm font-semibold text-zinc-900">{{ $this->jornada->inscripcionAbierta() ? 'Inscripción abierta' : 'Periodo de inscripción' }}</span>
                <span class="text-sm text-zinc-600">{{ ucfirst($this->jornada->periodoInscripcion()) }}</span>
            </div>
            <span class="ms-auto shrink-0 rounded-full bg-accent px-3 py-1 text-xs font-semibold text-accent-foreground">{{ $this->jornada->plazo() }}</span>
        </div>

        <p class="sf-jornada-bienvenida text-center text-base leading-relaxed whitespace-pre-line text-zinc-700">{{ $this->jornada->bienvenidaPagina() }}</p>

        {{-- Cómo inscribirse en tres pasos --}}
        <ol class="grid gap-3 sm:grid-cols-3">
            @foreach (['Escribe tu RFC y tu CURP', 'Elige hasta '.$this->jornada->max_cursos.' '.($this->jornada->max_cursos === 1 ? 'curso' : 'cursos'), 'Recibe tu acceso por correo'] as $paso => $texto)
                <li wire:key="paso-{{ $paso }}" class="flex items-center gap-3 rounded-lg border border-zinc-200 p-3 sm:flex-col sm:text-center">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-accent text-sm font-bold text-accent-foreground">{{ $paso + 1 }}</span>
                    <span class="text-sm font-medium text-zinc-800">{{ $texto }}</span>
                </li>
            @endforeach
        </ol>

        @if ($this->jornada->cursos->isNotEmpty())
            <details class="group rounded-lg border border-zinc-200 px-4 py-3 text-sm">
                <summary class="cursor-pointer font-medium text-accent-content">Ver los {{ $this->jornada->cursos->count() }} cursos que se ofrecen</summary>
                <ul class="mt-3 flex flex-col gap-1.5 text-zinc-700">
                    @foreach ($this->jornada->cursos as $curso)
                        <li wire:key="oferta-{{ $curso->id }}" class="flex gap-2"><flux:icon.check-circle variant="mini" class="mt-0.5 size-4 shrink-0 text-accent-content" />{{ $curso->nombre }}</li>
                    @endforeach
                </ul>
            </details>
        @endif

        <form wire:submit="identificar" class="flex flex-col gap-4 rounded-xl bg-zinc-50 p-4 sm:p-5">
            <flux:heading size="sm">Paso 1: identifícate</flux:heading>
            <flux:input wire:model="rfc" label="RFC" maxlength="13" required autofocus autocomplete="off" class="uppercase" placeholder="13 caracteres" />
            <flux:input wire:model="curp" label="CURP" maxlength="18" required autocomplete="off" class="uppercase" placeholder="18 caracteres" />
            <flux:button variant="primary" type="submit" icon-trailing="arrow-right" class="w-full">Continuar</flux:button>
            <flux:text class="text-center text-xs">Solo usamos tus datos para encontrarte en el padrón de figuras educativas.</flux:text>
        </form>
    @else
        <x-auth-header :title="$this->jornada->nombre" :description="$this->figura->nombre_completo" />

        @if ($this->inscripciones->isNotEmpty())
            <div class="flex flex-col gap-2">
                <flux:heading size="sm">Tus cursos en esta jornada</flux:heading>
                @foreach ($this->inscripciones as $inscripcion)
                    <div wire:key="inscripcion-{{ $inscripcion->id }}" class="flex items-center justify-between gap-3 rounded-lg border border-zinc-200 p-3 text-sm dark:border-zinc-700">
                        <div>
                            <div class="font-medium">{{ $inscripcion->orden }}.º {{ $inscripcion->curso->nombre }}</div>
                            <div class="text-zinc-500">{{ $inscripcion->yaSolicitada() ? 'Enviado a la Dirección Nacional' : ($inscripcion->orden > 1 ? 'Se solicita al concluir tu 1.er curso' : 'Pendiente de envío') }}</div>
                        </div>
                        @unless ($inscripcion->yaSolicitada())
                            <flux:button size="sm" variant="ghost" wire:click="quitar({{ $inscripcion->id }})" wire:confirm="¿Quitar este curso?">Quitar</flux:button>
                        @endunless
                    </div>
                @endforeach
            </div>
        @endif

        @if ($this->lugares() > 0)
            <form wire:submit="inscribir" class="flex flex-col gap-4">
                <flux:heading size="sm">{{ $this->inscripciones->isEmpty() ? 'Elige tus cursos' : 'Agregar otro curso' }}</flux:heading>
                <flux:text>Puedes tomar hasta {{ $this->jornada->max_cursos }} cursos. Se solicitan uno a la vez: el segundo, cuando concluyas el primero. No aparecen los cursos que ya acreditaste.</flux:text>
                @for ($lugar = 0; $lugar < $this->lugares(); $lugar++)
                    <flux:select wire:key="lugar-{{ $lugar }}" wire:model="seleccion.{{ $lugar }}" :label="($this->inscripciones->count() + $lugar + 1).'.º curso'.($lugar > 0 ? ' (opcional)' : '')" placeholder="Elige un curso">
                        @foreach ($this->disponibles as $curso)
                            <flux:select.option wire:key="curso-{{ $lugar }}-{{ $curso->id }}" :value="$curso->id">{{ $curso->nombre }}</flux:select.option>
                        @endforeach
                    </flux:select>
                @endfor
                <flux:input wire:model="correo" type="email" label="Correo electrónico" description="Ahí te llegará el acceso a la plataforma." />
                <flux:error name="cursos" />
                <flux:button variant="primary" type="submit" class="w-full">Inscribirme</flux:button>
            </form>
        @elseif ($this->inscripciones->isEmpty())
            <flux:callout variant="warning" text="Ya acreditaste todos los cursos que se ofrecen en esta jornada." />
        @endif

        <div class="text-center text-sm">
            <flux:link wire:click="salir" class="cursor-pointer">Salir</flux:link>
        </div>
    @endif
</div>
