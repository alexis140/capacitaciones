<?php

namespace App\Http\Controllers;

use App\Http\Resources\InstructorResource;
use App\Models\Instructor;
use App\Rules\InstitutionalEmail;
use Illuminate\Http\Request;

class InstructorController extends Controller
{
    public function index(Request $request)
    {
        $query = Instructor::query();

        if ($request->filled('activo')) {
            $query->where('activo', $request->activo);
        }

        return InstructorResource::collection($query->orderBy('apellidos')->get());
    }

    public function show(Instructor $instructor)
    {
        return $this->success(new InstructorResource($instructor), 'Facilitador obtenido');
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255', new InstitutionalEmail(), 'unique:instructores,email'],
            'telefono' => ['nullable', 'string', 'max:50'],
            'especialidad' => ['nullable', 'string', 'max:255'],
            'activo' => ['boolean'],
        ]);

        $instructor = Instructor::create($request->only(['nombre', 'apellidos', 'email', 'telefono', 'especialidad', 'activo']));

        return $this->success(new InstructorResource($instructor), 'Facilitador creado', 201);
    }

    public function update(Request $request, Instructor $instructor)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:255'],
            'apellidos' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'email', 'max:255', new InstitutionalEmail(), 'unique:instructores,email,' . $instructor->id],
            'telefono' => ['nullable', 'string', 'max:50'],
            'especialidad' => ['nullable', 'string', 'max:255'],
            'activo' => ['boolean'],
        ]);

        $instructor->update($request->only(['nombre', 'apellidos', 'email', 'telefono', 'especialidad', 'activo']));

        return $this->success(new InstructorResource($instructor), 'Facilitador actualizado');
    }

    public function destroy(Instructor $instructor)
    {
        if ($instructor->capacitaciones()->withTrashed()->exists()) {
            return $this->error('El facilitador tiene capacitaciones asociadas. Puedes editarlo y desactivar su disponibilidad.', 409);
        }

        $instructor->delete();

        return $this->success(null, 'Facilitador eliminado');
    }
}
