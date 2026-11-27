<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Copia todas las fotos y videos del servidor (storage/app/public) a Supabase Storage,
 * con las mismas rutas. No borra nada del servidor y no cambia la base de datos.
 *
 *   php artisan tienda:fotos-a-supabase --probar   → solo lista lo que copiaría
 *   php artisan tienda:fotos-a-supabase            → copia (salta las que ya están)
 */
class CopyImagesToSupabase extends Command
{
    protected $signature = 'tienda:fotos-a-supabase
        {--probar : Solo muestra qué se copiaría, sin subir nada}
        {--desde=public : Disco de origen}
        {--hacia=supabase : Disco de destino}';

    protected $description = 'Copia las fotos y videos de la tienda a Supabase Storage';

    public function handle(): int
    {
        $from = Storage::disk($this->option('desde'));
        $to = Storage::disk($this->option('hacia'));
        $dryRun = (bool) $this->option('probar');

        // Carpetas internas que no son fotos de la tienda
        $files = collect($from->allFiles())
            ->reject(fn ($f) => str_starts_with($f, 'livewire-tmp/') || basename($f) === '.gitignore')
            ->values();

        if ($files->isEmpty()) {
            $this->info('No hay archivos para copiar.');

            return self::SUCCESS;
        }

        if (! $dryRun) {
            try {
                $existing = collect($to->allFiles())->flip();
            } catch (\Throwable $e) {
                $this->error('No se pudo conectar con Supabase Storage: '.$e->getMessage());
                $this->line('Revisa SUPABASE_URL, SUPABASE_S3_KEY, SUPABASE_S3_SECRET y que exista la cubeta "'.config('filesystems.disks.supabase.bucket').'".');

                return self::FAILURE;
            }
        }

        $copied = $skipped = $failed = 0;
        $bytes = 0;
        $bar = $this->output->createProgressBar($files->count());

        foreach ($files as $file) {
            $size = $from->size($file);
            if ($dryRun) {
                $this->line(sprintf('  %s (%s)', $file, $this->human($size)));
                $bytes += $size;
                $copied++;

                continue;
            }
            if (isset($existing[$file])) {
                $skipped++;
                $bar->advance();

                continue;
            }
            try {
                $stream = $from->readStream($file);
                $to->writeStream($file, $stream, ['ContentType' => $from->mimeType($file) ?: 'application/octet-stream']);
                if (is_resource($stream)) {
                    fclose($stream);
                }
                $copied++;
                $bytes += $size;
            } catch (\Throwable $e) {
                $failed++;
                $this->newLine();
                $this->warn("  No se pudo copiar $file: ".$e->getMessage());
            }
            $bar->advance();
        }

        if (! $dryRun) {
            $bar->finish();
            $this->newLine(2);
        }

        $this->info(($dryRun ? 'Se copiarían' : 'Copiados').": $copied archivos (".$this->human($bytes).')'
            .($skipped ? " · ya estaban: $skipped" : '')
            .($failed ? " · con error: $failed" : ''));

        if (! $dryRun && $failed === 0) {
            $this->line('Listo. Ahora pon IMAGES_DISK=supabase en el .env y ejecuta: php artisan config:clear');
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    private function human(int $bytes): string
    {
        return $bytes >= 1048576 ? round($bytes / 1048576, 1).' MB' : round($bytes / 1024).' KB';
    }
}
