<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Session;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SessionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Session::withCount(['creneaux', 'examens']);

        if ($request->has('annee_universitaire')) {
            $query->where('annee_universitaire', $request->annee_universitaire);
        }

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->has('semestre')) {
            $query->where('semestre', $request->semestre);
        }

        $sessions = $query->orderBy('date_debut', 'desc')->get();

        return response()->json($sessions);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nom' => 'required|string|max:255',
            'type' => 'required|in:normale,rattrapage',
            'annee_universitaire' => 'required|string|max:9',
            'semestre' => 'required|integer|min:1|max:2',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after_or_equal:date_debut',
        ]);

        $validated['created_by'] = auth()->id();
        $validated['statut'] = 'brouillon';

        $session = Session::create($validated);

        return response()->json([
            'message' => 'Session créée avec succès.',
            'session' => $session,
        ], 201);
    }

    public function show(Session $session): JsonResponse
    {
        return response()->json($session->load(['creneaux', 'examens.module', 'examens.salle']));
    }

    public function update(Request $request, Session $session): JsonResponse
    {
        if ($session->statut === 'terminee') {
            return response()->json([
                'message' => 'Impossible de modifier une session terminée.',
            ], 422);
        }

        $validated = $request->validate([
            'nom' => 'sometimes|string|max:255',
            'type' => 'sometimes|in:normale,rattrapage',
            'annee_universitaire' => 'sometimes|string|max:9',
            'semestre' => 'sometimes|integer|min:1|max:2',
            'date_debut' => 'sometimes|date',
            'date_fin' => 'sometimes|date|after_or_equal:date_debut',
        ]);

        $session->update($validated);

        return response()->json([
            'message' => 'Session mise à jour.',
            'session' => $session,
        ]);
    }

    public function destroy(Session $session): JsonResponse
    {
        if ($session->examens()->count() > 0) {
            return response()->json([
                'message' => 'Impossible de supprimer une session avec des examens.',
            ], 422);
        }

        $session->delete();

        return response()->json([
            'message' => 'Session supprimée.',
        ]);
    }

    public function valider(Session $session): JsonResponse
    {
        if ($session->statut !== 'planification') {
            return response()->json([
                'message' => 'La session doit être en planification pour être validée.',
            ], 422);
        }

        $session->update(['statut' => 'validee']);

        return response()->json([
            'message' => 'Session validée.',
            'session' => $session,
        ]);
    }

    public function publier(Session $session): JsonResponse
    {
        $session->update(['statut' => 'planification']);

        return response()->json([
            'message' => 'Session mise en planification.',
            'session' => $session,
        ]);
    }

    public function terminer(Session $session): JsonResponse
    {
        $session->update(['statut' => 'terminee']);

        return response()->json([
            'message' => 'Session terminée.',
            'session' => $session,
        ]);
    }

    public function creneaux(Session $session): JsonResponse
    {
        return response()->json($session->creneaux()->orderBy('date')->orderBy('heure_debut')->get());
    }

    public function anneesUniversitaires(): JsonResponse
    {
        $annees = Session::distinct()->pluck('annee_universitaire');
        return response()->json($annees);
    }
}
