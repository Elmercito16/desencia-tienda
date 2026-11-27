<?php

namespace App\Providers;

use App\Support\LocalTime;
use Filament\Forms\Components\FileUpload;
use Filament\Support\Facades\FilamentTimezone;
use Filament\Tables\Columns\ImageColumn;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory;
use Symfony\Component\Mailer\Transport\Dsn;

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

        // Correos por Brevo (MAIL_MAILER=brevo): usa su API por https en vez de SMTP
        Mail::extend('brevo', fn () => (new BrevoTransportFactory)->create(
            new Dsn('brevo+api', 'default', (string) config('services.brevo.key'))
        ));
    }
}
