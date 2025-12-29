<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Specialite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SpecialiteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Specialite::with('filiere')->withCount('groupes', 'modules');

        if ($request->has('filiere_id')) {
            $query->where('filiere_id', $request->filiere_id);
        }

        if ($request->has('annee')) {
            $query->where('annee', $request->annee);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $specialites = $query->orderBy('nom')->get();

        return response()->json($specialites);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'filiere_id' => 'required|exists:filieres,id',
            'code' => 'required|string|max:20|unique:specialites',
            'nom' => 'required|string|max:255',
            'annee' => 'required|integer|min:1|max:5',
        ]);

        $specialite = Specialite::create($validated);

        return response()->json([
            'message' => 'Spécialité créée avec succès.',
            'specialite' => $specialite->load('filiere'),
        ], 201);
    }

    public function show(Specialite $specialite): JsonResponse
    {
        return response()->json($specialite->load(['filiere', 'groupes', 'modules']));
    }

    public function update(Request $request, Specialite $specialite): JsonResponse
    {
        $validated = $request->validate([
            'filiere_id' => 'sometimes|exists:filieres,id',
            'code' => 'sometimes|string|max:20|unique:specialites,code,' . $specialite->id,
            'nom' => 'sometimes|string|max:255',
            'annee' => 'sometimes|integer|min:1|max:5',
        ]);

        $specialite->update($validated);

        return response()->json([
            'message' => 'Spécialité mise à jour.',
            'specialite' => $specialite->load('filiere'),
        ]);
    }

    public function destroy(Specialite $specialite): JsonResponse
    {
        if ($specialite->groupes()->count() > 0 || $specialite->modules()->count() > 0) {
            return response()->json([
                'message' => 'Impossible de supprimer une spécialité avec des groupes ou modules.',
            ], 422);
        }

        $specialite->delete();

        return response()->json([
            'message' => 'Spécialité supprimée.',
        ]);
    }

    public function groupes(Specialite $specialite): JsonResponse
    {
        return response()->json($specialite->groupes);
    }

    public function modules(Specialite $specialite): JsonResponse
    {
        return response()->json($specialite->modules()->with('responsable')->get());
    }
}
