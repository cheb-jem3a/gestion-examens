<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Indisponibilite;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IndisponibiliteController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Indisponibilite::with('enseignant');

        // Si non-admin, ne voir que ses propres indisponibilités
        if (!auth()->user()->canManageExamens()) {
            $query->where('user_id', auth()->id());
        } elseif ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }

        $indisponibilites = $query->orderBy('date_debut', 'desc')->get();

        return response()->json($indisponibilites);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date_debut' => 'required|date|after_or_equal:today',
            'date_fin' => 'required|date|after_or_equal:date_debut',
            'motif' => 'nullable|string|max:500',
        ]);

        $validated['user_id'] = auth()->id();
        $validated['statut'] = 'en_attente';

        $indisponibilite = Indisponibilite::create($validated);

        return response()->json([
            'message' => 'Indisponibilité déclarée. En attente d\'approbation.',
            'indisponibilite' => $indisponibilite,
        ], 201);
    }

    public function show(Indisponibilite $indisponibilite): JsonResponse
    {
        // Vérifier l'accès
        if (!auth()->user()->canManageExamens() && $indisponibilite->user_id !== auth()->id()) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        return response()->json($indisponibilite->load('enseignant'));
    }

    public function update(Request $request, Indisponibilite $indisponibilite): JsonResponse
    {
        // Seul le propriétaire peut modifier, et seulement si en attente
        if ($indisponibilite->user_id !== auth()->id()) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        if ($indisponibilite->statut !== 'en_attente') {
            return response()->json([
                'message' => 'Impossible de modifier une indisponibilité déjà traitée.',
            ], 422);
        }

        $validated = $request->validate([
            'date_debut' => 'sometimes|date|after_or_equal:today',
            'date_fin' => 'sometimes|date|after_or_equal:date_debut',
            'motif' => 'nullable|string|max:500',
        ]);

        $indisponibilite->update($validated);

        return response()->json([
            'message' => 'Indisponibilité mise à jour.',
            'indisponibilite' => $indisponibilite,
        ]);
    }

    public function destroy(Indisponibilite $indisponibilite): JsonResponse
    {
        // Seul le propriétaire peut supprimer, et seulement si en attente
        if ($indisponibilite->user_id !== auth()->id() && !auth()->user()->canManageExamens()) {
            return response()->json(['message' => 'Non autorisé.'], 403);
        }

        if ($indisponibilite->statut !== 'en_attente' && !auth()->user()->canManageExamens()) {
            return response()->json([
                'message' => 'Impossible de supprimer une indisponibilité déjà traitée.',
            ], 422);
        }

        $indisponibilite->delete();

        return response()->json([
            'message' => 'Indisponibilité supprimée.',
        ]);
    }

    public function approuver(Indisponibilite $indisponibilite): JsonResponse
    {
        $indisponibilite->update(['statut' => 'approuvee']);

        return response()->json([
            'message' => 'Indisponibilité approuvée.',
            'indisponibilite' => $indisponibilite,
        ]);
    }

    public function refuser(Indisponibilite $indisponibilite): JsonResponse
    {
        $indisponibilite->update(['statut' => 'refusee']);

        return response()->json([
            'message' => 'Indisponibilité refusée.',
            'indisponibilite' => $indisponibilite,
        ]);
    }

    public function enAttente(): JsonResponse
    {
        $indisponibilites = Indisponibilite::with('enseignant')
            ->enAttente()
            ->orderBy('created_at')
            ->get();

        return response()->json($indisponibilites);
    }
}
