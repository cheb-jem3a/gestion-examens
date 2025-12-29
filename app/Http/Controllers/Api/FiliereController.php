<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Filiere;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FiliereController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Filiere::withCount('specialites');

        if ($request->has('cycle')) {
            $query->where('cycle', $request->cycle);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $filieres = $query->orderBy('nom')->get();

        return response()->json($filieres);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|max:20|unique:filieres',
            'nom' => 'required|string|max:255',
            'cycle' => 'required|in:licence,master,doctorat',
        ]);

        $filiere = Filiere::create($validated);

        return response()->json([
            'message' => 'Filière créée avec succès.',
            'filiere' => $filiere,
        ], 201);
    }

    public function show(Filiere $filiere): JsonResponse
    {
        return response()->json($filiere->load('specialites'));
    }

    public function update(Request $request, Filiere $filiere): JsonResponse
    {
        $validated = $request->validate([
            'code' => 'sometimes|string|max:20|unique:filieres,code,' . $filiere->id,
            'nom' => 'sometimes|string|max:255',
            'cycle' => 'sometimes|in:licence,master,doctorat',
        ]);

        $filiere->update($validated);

        return response()->json([
            'message' => 'Filière mise à jour.',
            'filiere' => $filiere,
        ]);
    }

    public function destroy(Filiere $filiere): JsonResponse
    {
        if ($filiere->specialites()->count() > 0) {
            return response()->json([
                'message' => 'Impossible de supprimer une filière avec des spécialités.',
            ], 422);
        }

        $filiere->delete();

        return response()->json([
            'message' => 'Filière supprimée.',
        ]);
    }

    public function specialites(Filiere $filiere): JsonResponse
    {
        return response()->json($filiere->specialites()->withCount('groupes', 'modules')->get());
    }
}
