<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Groupe;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GroupeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Groupe::with('specialite.filiere');

        if ($request->has('specialite_id')) {
            $query->where('specialite_id', $request->specialite_id);
        }

        if ($request->has('search')) {
            $query->where('nom', 'like', "%{$request->search}%");
        }

        $groupes = $query->orderBy('nom')->get();

        return response()->json($groupes);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'specialite_id' => 'required|exists:specialites,id',
            'nom' => 'required|string|max:50',
            'effectif' => 'nullable|integer|min:0',
        ]);

        $groupe = Groupe::create($validated);

        return response()->json([
            'message' => 'Groupe créé avec succès.',
            'groupe' => $groupe->load('specialite'),
        ], 201);
    }

    public function show(Groupe $groupe): JsonResponse
    {
        return response()->json($groupe->load(['specialite.filiere', 'etudiants']));
    }

    public function update(Request $request, Groupe $groupe): JsonResponse
    {
        $validated = $request->validate([
            'specialite_id' => 'sometimes|exists:specialites,id',
            'nom' => 'sometimes|string|max:50',
            'effectif' => 'nullable|integer|min:0',
        ]);

        $groupe->update($validated);

        return response()->json([
            'message' => 'Groupe mis à jour.',
            'groupe' => $groupe->load('specialite'),
        ]);
    }

    public function destroy(Groupe $groupe): JsonResponse
    {
        if ($groupe->examens()->count() > 0) {
            return response()->json([
                'message' => 'Impossible de supprimer un groupe avec des examens.',
            ], 422);
        }

        $groupe->delete();

        return response()->json([
            'message' => 'Groupe supprimé.',
        ]);
    }

    public function addEtudiants(Request $request, Groupe $groupe): JsonResponse
    {
        $validated = $request->validate([
            'user_ids' => 'required|array',
            'user_ids.*' => 'exists:users,id',
        ]);

        $groupe->etudiants()->syncWithoutDetaching($validated['user_ids']);
        $groupe->update(['effectif' => $groupe->etudiants()->count()]);

        return response()->json([
            'message' => 'Étudiants ajoutés au groupe.',
            'groupe' => $groupe->load('etudiants'),
        ]);
    }

    public function removeEtudiant(Groupe $groupe, int $userId): JsonResponse
    {
        $groupe->etudiants()->detach($userId);
        $groupe->update(['effectif' => $groupe->etudiants()->count()]);

        return response()->json([
            'message' => 'Étudiant retiré du groupe.',
        ]);
    }
}
