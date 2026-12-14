<?php

namespace App\Http\Controllers;

use App\Models\RegistroCapacitacion;
use App\Models\Notificacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegistroCapacitacionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $data = $request->validate(['per_page' => ['sometimes', 'integer', 'in:15,25,50']]);
        $registros = RegistroCapacitacion::query()
            ->when(!$user->isAdmin(), fn ($query) => $query->where('user_id', $user->id))
            ->orderByDesc('id')
            ->paginate((int) ($data['per_page'] ?? 15), ['id', 'nombre_colaborador', 'capacitacion', 'fecha', 'horas']);

        return $this->success($registros);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403);

        $data = $request->validate([
            'capacitacion' => ['required', 'string', 'max:255'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'horas' => ['required', 'numeric', 'min:0.01', 'max:99999.99', 'decimal:0,2'],
        ]);
        $registro = DB::transaction(function () use ($data, $user) {
            $registro = RegistroCapacitacion::create($data + [
                'user_id' => $user->id,
                'nombre_colaborador' => $user->name,
            ]);
            Notificacion::avisarAdministradores(
                'Capacitación registrada',
                "{$user->name} registró «{$registro->capacitacion}» ({$registro->horas} h).",
                'capacitacion_registrada',
                '/capacitaciones#registros-colaboradores',
                $registro,
            );

            return $registro;
        });

        return $this->success($registro, 'Capacitación registrada', 201);
    }
}
