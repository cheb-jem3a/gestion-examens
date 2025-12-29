<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Salle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SalleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Salle::query();

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('batiment')) {
            $query->where('batiment', $request->batiment);
        }

        if ($request->has('capacite_min')) {
            $query->where('capacite', '>=', $request->capacite_min);
        }

        if ($request->has('active')) {
            $query->where('is_active', $request->boolean('active'));
        }

        if ($request->has('search')) {
            $query->where('nom', 'like', "%{$request->search}%");
        }

        $salles = $query->orderBy('batiment')->orderBy('nom')->get();

        return response()->json($salles);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:100',
            'batiment' => 'nullable|string|max:100',
            'capacite' => 'required|integer|min:1',
            'type' => 'required|in:amphitheatre,salle_td,salle_tp,autre',
            'equipements' => 'nullable|array',
        ]);

        $salle = Salle::create($validated);

        return response()->json([
            'message' => 'Salle créée avec succès.',
            'salle' => $salle,
        ], 201);
    }

    public function show(Salle $salle): JsonResponse
    {
        return response()->json($salle);
    }

    public function update(Request $request, Salle $salle): JsonResponse
    {
        $validated = $request->validate([
            'nom' => 'sometimes|string|max:100',
            'batiment' => 'nullable|string|max:100',
            'capacite' => 'sometimes|integer|min:1',
            'type' => 'sometimes|in:amphitheatre,salle_td,salle_tp,autre',
            'equipements' => 'nullable|array',
            'is_active' => 'sometimes|boolean',
        ]);

        $salle->update($validated);

        return response()->json([
            'message' => 'Salle mise à jour.',
            'salle' => $salle,
        ]);
    }

    public function destroy(Salle $salle): JsonResponse
    {
        if ($salle->examens()->whereIn('statut', ['planifie', 'confirme'])->count() > 0) {
            return response()->json([
                'message' => 'Impossible de supprimer une salle avec des examens planifiés.',
            ], 422);
        }

        $salle->delete();

        return response()->json([
            'message' => 'Salle supprimée.',
        ]);
    }

    public function disponibles(Request $request): JsonResponse
    {
        $request->validate([
            'creneau_id' => 'required|exists:creneaux,id',
            'capacite_min' => 'nullable|integer|min:1',
        ]);

        $query = Salle::disponible($request->creneau_id);

        if ($request->has('capacite_min')) {
            $query->where('capacite', '>=', $request->capacite_min);
        }

        $salles = $query->orderBy('capacite', 'desc')->get();

        return response()->json($salles);
    }

    public function batiments(): JsonResponse
    {
        $batiments = Salle::distinct()->whereNotNull('batiment')->pluck('batiment');
        return response()->json($batiments);
    }
}
