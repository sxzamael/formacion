<?php

use Illuminate\Support\Facades\Route;

// Por ahora la raíz lleva directo al panel
Route::redirect('/', '/admin')->name('home');

// Inscripción de las figuras a la jornada de formación en línea: se identifican con RFC y CURP, sin cuenta
Route::livewire('jornada', 'pages::jornada')->name('jornada.inscripcion');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';
