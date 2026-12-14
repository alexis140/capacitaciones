<?php

namespace App\Http\Controllers;

use App\Services\RespaldoBaseDatos;
use Illuminate\Support\Facades\File;
use Throwable;

class RespaldoController extends Controller
{
    public function descargar(RespaldoBaseDatos $respaldo)
    {
        $root = storage_path('app/private/respaldos');
        File::ensureDirectoryExists($root, 0700);
        $path = tempnam($root, 'base-');
        if ($path === false) {
            return $this->error('No se pudo preparar el respaldo.', 500);
        }

        try {
            $extension = $respaldo->generar($path, 45);
            clearstatcache(true, $path);
            return response()->download($path, 'capacitaciones-'.now('America/El_Salvador')->format('Ymd-His').'.'.$extension, [
                'Content-Type' => 'application/octet-stream',
                'Cache-Control' => 'private, no-store',
            ])->deleteFileAfterSend();
        } catch (Throwable $error) {
            File::delete($path);
            report($error);
            return $this->error('No se pudo generar el respaldo de la base de datos.', 503);
        }
    }
}
