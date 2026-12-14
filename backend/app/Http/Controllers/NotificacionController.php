<?php

namespace App\Http\Controllers;

use App\Http\Resources\NotificacionResource;
use App\Models\Notificacion;
use Illuminate\Http\Request;

class NotificacionController extends Controller
{
    public function index(Request $request)
    {
        $query = Notificacion::where('user_id', $request->user()->id);

        if ($request->filled('leida')) {
            $query->where('leida', $request->leida);
        }

        $perPage = max(1, min(50, $request->integer('per_page', 20)));
        $notificaciones = $query->latest()->orderByDesc('id')->paginate($perPage);

        return NotificacionResource::collection($notificaciones)
            ->additional(['no_leidas' => $this->noLeidasDelUsuario($request)->count()]);
    }

    public function noLeidas(Request $request)
    {
        $query = $this->noLeidasDelUsuario($request);
        if ($request->boolean('solo_conteo')) {
            return $this->success(['no_leidas' => $query->count()]);
        }

        $notificaciones = $query->latest()->orderByDesc('id')
            ->limit(10)
            ->get();

        return NotificacionResource::collection($notificaciones);
    }

    private function noLeidasDelUsuario(Request $request)
    {
        return Notificacion::where('user_id', $request->user()->id)->noLeidas();
    }

    public function show(Request $request, Notificacion $notificacion)
    {
        if ($notificacion->user_id !== $request->user()->id) {
            return $this->error('No autorizado', 403);
        }

        return $this->success(new NotificacionResource($notificacion), 'Notificación obtenida');
    }

    public function marcarLeida(Request $request, Notificacion $notificacion)
    {
        if ($notificacion->user_id !== $request->user()->id) {
            return $this->error('No autorizado', 403);
        }

        $notificacion->update(['leida' => true, 'leida_at' => now()]);

        return $this->success(null, 'Notificación marcada como leída');
    }

    public function marcarTodasLeidas(Request $request)
    {
        Notificacion::where('user_id', $request->user()->id)
            ->where('leida', false)
            ->update(['leida' => true, 'leida_at' => now()]);

        return $this->success(null, 'Todas las notificaciones marcadas como leídas');
    }

    public function destroy(Notificacion $notificacion)
    {
        if ($notificacion->user_id !== request()->user()->id) {
            return $this->error('No autorizado', 403);
        }

        $notificacion->delete();

        return $this->success(null, 'Notificación eliminada');
    }
}
