<?php

namespace App\Providers;

use App\Support\LocalTime;
use Filament\Support\Facades\FilamentTimezone;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // El panel muestra todas las fechas y horas en hora de Perú (en la base se guardan en UTC)
        FilamentTimezone::set(LocalTime::TZ);
    }
}
