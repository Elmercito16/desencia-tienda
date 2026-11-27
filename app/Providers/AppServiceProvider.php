<?php

namespace App\Providers;

use App\Support\LocalTime;
use Filament\Forms\Components\FileUpload;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Columns\ImageColumn;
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

        // Las fotos de la tienda son públicas en cualquier disco (también en Supabase Storage):
        // el panel las muestra con su dirección normal, sin enlaces firmados que caducan.
        FileUpload::configureUsing(fn (FileUpload $c) => $c->visibility('public'));
        ImageColumn::configureUsing(fn (ImageColumn $c) => $c->visibility('public'));
    }
}
