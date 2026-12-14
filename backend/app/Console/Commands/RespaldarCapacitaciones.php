<?php

namespace App\Console\Commands;

use App\Models\Diploma;
use App\Models\Evidencia;
use Illuminate\Console\Command;
use App\Services\RespaldoBaseDatos;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class RespaldarCapacitaciones extends Command
{
    protected $signature = 'capacitaciones:respaldar';

    protected $description = 'Genera un respaldo privado de la base de datos y de los documentos registrados';

    public function handle(RespaldoBaseDatos $respaldo): int
    {
        $id = now('America/El_Salvador')->format('Ymd-His').'-'.Str::uuid();
        $root = storage_path('app/private/respaldos');
        $stage = $root.'/'.$id;
        $output = $root.'/capacitaciones-'.$id.'.zip';

        File::ensureDirectoryExists($root, 0700);
        File::ensureDirectoryExists($stage, 0700);
        try {
            $databaseFile = $stage.'/base-de-datos';
            $extension = $respaldo->generar($databaseFile, 1800);

            $zip = new ZipArchive;
            if ($zip->open($stage.'/respaldo.zip', ZipArchive::CREATE) !== true) {
                throw new RuntimeException('No se pudo crear el archivo ZIP.');
            }

            $disk = Storage::disk('public');
            $missing = [];
            if (!$zip->addFile($databaseFile, 'base-de-datos.'.$extension)) {
                throw new RuntimeException('No se pudo añadir la base de datos al ZIP.');
            }
            foreach (['evidencias' => Evidencia::class, 'diplomas' => Diploma::class] as $type => $model) {
                foreach ($model::query()->whereNotNull('archivo')->select('id', 'archivo')->lazyById() as $document) {
                    $path = $document->archivo;
                    if (!$path || $path === $type.'/placeholder.pdf') {
                        continue;
                    }
                    if (!str_starts_with($path, $type.'/') || !$disk->exists($path)) {
                        $missing[] = ['tipo' => $type, 'id' => $document->id, 'archivo' => $path];
                        continue;
                    }
                    $source = $disk->readStream($path);
                    $local = $stage.'/'.$type.'-'.$document->id;
                    $target = fopen($local, 'wb');
                    try {
                        if (!$source || !$target || stream_copy_to_stream($source, $target) === false) {
                            throw new RuntimeException('No se pudo copiar '.$path);
                        }
                    } finally {
                        if (is_resource($source)) fclose($source);
                        if (is_resource($target)) fclose($target);
                    }
                    if (!$zip->addFile($local, 'documentos/'.$path)) {
                        throw new RuntimeException('No se pudo añadir el documento '.$path.' al ZIP.');
                    }
                }
            }
            $zip->addFromString('documentos-no-disponibles.json', json_encode($missing, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            if (!$zip->close() || !rename($stage.'/respaldo.zip', $output)) {
                throw new RuntimeException('No se pudo guardar el respaldo.');
            }
            chmod($output, 0600);
            if ($missing) {
                $this->warn(count($missing).' documentos registrados no estaban disponibles. Consulta el manifiesto.');
            }
            $this->info('Respaldo creado en '.$output);
            return $missing ? self::FAILURE : self::SUCCESS;
        } catch (\Throwable $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        } finally {
            unset($zip);
            File::deleteDirectory($stage);
        }
    }
}
