<?php

namespace App\Http\Controllers;

use App\Http\Requests\ColaboradorRequest;
use App\Http\Resources\ColaboradorResource;
use App\Models\Colaborador;
use Illuminate\Http\Request;

class ColaboradorController extends Controller
{
    public function index(Request $request)
    {
        $query = Colaborador::with(['area']);

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('activo') && $request->input('activo') !== 'todos') {
            $query->where('activo', $request->boolean('activo'));
        } elseif (!$request->filled('activo')) {
            $query->where('activo', true);
        }

        if ($request->filled('area_id')) {
            $query->where('area_id', $request->area_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'like', "%{$search}%")
                  ->orWhere('apellidos', 'like', "%{$search}%")
                  ->orWhere('correo', 'like', "%{$search}%")
                  ->orWhere('cargo', 'like', "%{$search}%");
            });
        }

        $perPage = $request->input('per_page', 15);
        $colaboradores = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return ColaboradorResource::collection($colaboradores);
    }

    public function show(Colaborador $colaborador)
    {
        $colaborador->load(['area', 'inscripciones.capacitacion', 'diplomas', 'evidencias']);

        $totalHoras = $colaborador->inscripciones->sum('horas');

        return $this->success([
            'colaborador' => new ColaboradorResource($colaborador),
            'capacitaciones_realizadas' => $colaborador->inscripciones,
            'total_horas' => $totalHoras,
            'diplomas' => $colaborador->diplomas,
            'evidencias' => $colaborador->evidencias,
        ]);
    }

    private function sincronizarCuenta(Colaborador $c): void
    {
        $activo = $c->estado === 'activo';
        $u = $c->usuario ?? \App\Models\User::where('email',$c->correo)->first();
        if (!$u) $u = \App\Models\User::create(['name'=>$c->nombre_completo,'email'=>$c->correo,'password'=>\Illuminate\Support\Str::random(48),'rol'=>'usuario','activo'=>$activo]);
        abort_if($u->colaborador()->where('id','!=',$c->id)->exists(),422,'La cuenta ya pertenece a otro colaborador.');
        $u->update(['name'=>$c->nombre_completo,'email'=>$c->correo,'activo'=>$u->isAdmin() ? $u->activo : $activo]);
        if (!$activo && !$u->isAdmin()) $u->tokens()->delete();
        $c->forceFill(['usuario_id'=>$u->id,'activo'=>$activo])->save();
    }
    public function store(ColaboradorRequest $request)
    {
        $colaborador = \Illuminate\Support\Facades\DB::transaction(function() use ($request) {
            $c = Colaborador::create($request->validated());
            $this->sincronizarCuenta($c);
            return $c;
        });

        return $this->success(new ColaboradorResource($colaborador), 'Colaborador creado exitosamente', 201);
    }

    public function update(ColaboradorRequest $request, Colaborador $colaborador)
    {
        \Illuminate\Support\Facades\DB::transaction(function() use ($request,$colaborador) {
            $colaborador->update($request->validated());
            $this->sincronizarCuenta($colaborador);
        });
        $colaborador->load(['area']);

        return $this->success(new ColaboradorResource($colaborador), 'Colaborador actualizado');
    }

    public function destroy(Colaborador $colaborador)
    {
        $colaborador->update(['activo' => false, 'estado'=>'inactivo']);
        $this->sincronizarCuenta($colaborador);

        return $this->success(null, 'Colaborador desactivado');
    }

    public function activate(Colaborador $colaborador)
    {
        $colaborador->update(['activo' => true, 'estado'=>'activo']);
        $this->sincronizarCuenta($colaborador);

        return $this->success(new ColaboradorResource($colaborador), 'Colaborador activado');
    }
}
