<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Module;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ModuleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Module::with(['specialite.filiere', 'responsable']);

        if ($request->has('specialite_id')) {
            $query->where('specialite_id', $request->specialite_id);
        }

        if ($request->has('semestre')) {
            $query->where('semestre', $request->semestre);
        }

        if ($request->has('responsable_id')) {
            $query->where('responsable_id', $request->responsable_id);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $modules = $query->orderBy('nom')->get();

        return response()->json($modules);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'specialite_id' => 'required|exists:specialites,id',
            'code' => 'required|string|max:20|unique:modules',
            'nom' => 'required|string|max:255',
            'coefficient' => 'nullable|numeric|min:0|max:10',
            'semestre' => 'required|integer|min:1|max:6',
            'responsable_id' => 'nullable|exists:users,id',
        ]);

        $module = Module::create($validated);

        return response()->json([
            'message' => 'Module créé avec succès.',
            'module' => $module->load(['specialite', 'responsable']),
        ], 201);
    }

    public function show(Module $module): JsonResponse
    {
        return response()->json($module->load(['specialite.filiere', 'responsable']));
    }

    public function update(Request $request, Module $module): JsonResponse
    {
        $validated = $request->validate([
            'specialite_id' => 'sometimes|exists:specialites,id',
            'code' => 'sometimes|string|max:20|unique:modules,code,' . $module->id,
            'nom' => 'sometimes|string|max:255',
            'coefficient' => 'nullable|numeric|min:0|max:10',
            'semestre' => 'sometimes|integer|min:1|max:6',
            'responsable_id' => 'nullable|exists:users,id',
        ]);

        $module->update($validated);

        return response()->json([
            'message' => 'Module mis à jour.',
            'module' => $module->load(['specialite', 'responsable']),
        ]);
    }

    public function destroy(Module $module): JsonResponse
    {
        if ($module->examens()->count() > 0) {
            return response()->json([
                'message' => 'Impossible de supprimer un module avec des examens.',
            ], 422);
        }

        $module->delete();

        return response()->json([
            'message' => 'Module supprimé.',
        ]);
    }
}
