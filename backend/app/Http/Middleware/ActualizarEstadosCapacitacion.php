<?php

namespace App\Http\Middleware;

use App\Models\Capacitacion;
use Closure;
use Illuminate\Http\Request;

class ActualizarEstadosCapacitacion
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()->isAdmin() && $request->isMethod('GET') && $request->is(
            'api/dashboard', 'api/capacitaciones', 'api/capacitaciones/*',
            'api/reportes/*', 'api/capacitaciones-sin-evidencia/*'
        )) {
            Capacitacion::actualizarEstados();
        }
        return $next($request);
    }
}
