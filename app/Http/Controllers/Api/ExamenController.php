<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Examen;
use App\Models\Creneau;
use App\Models\Salle;
use App\Models\Groupe;
use App\Services\ConflitDetectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExamenController extends Controller
{
    public function __construct(
        protected ConflitDetectionService $conflitService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Examen::with(['module.specialite', 'creneau', 'salle', 'groupes']);

        if ($request->has('session_id')) {
            $query->where('session_id', $request->session_id);
        }

        if ($request->has('module_id')) {
            $query->where('module_id', $request->module_id);
        }

        if ($request->has('salle_id')) {
            $query->where('salle_id', $request->salle_id);
        }

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }

        if ($request->has('date')) {
            $query->whereHas('creneau', function ($q) use ($request) {
                $q->whereDate('date', $request->date);
            });
        }

        $examens = $query->orderBy('created_at', 'desc')->get();

        return response()->json($examens);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_id' => 'required|exists:exam_sessions,id',
            'module_id' => 'required|exists:modules,id',
            'creneau_id' => 'required|exists:creneaux,id',
            'salle_id' => 'required|exists:salles,id',
            'duree_minutes' => 'nullable|integer|min:30|max:240',
            'observations' => 'nullable|string',
            'groupe_ids' => 'required|array|min:1',
            'groupe_ids.*' => 'exists:groupes,id',
        ]);

        // Vérifier les conflits
        $conflits = $this->conflitService->checkConflits(
            $validated['creneau_id'],
            $validated['salle_id'],
            $validated['groupe_ids']
        );

        if (!empty($conflits)) {
            return response()->json([
                'message' => 'Des conflits ont été détectés.',
                'conflits' => $conflits,
            ], 409);
        }

        // Vérifier la capacité de la salle
        $salle = Salle::find($validated['salle_id']);
        $effectifTotal = Groupe::whereIn('id', $validated['groupe_ids'])->sum('effectif');

        if ($effectifTotal > $salle->capacite) {
            return response()->json([
                'message' => "La capacité de la salle ({$salle->capacite}) est insuffisante pour l'effectif ({$effectifTotal}).",
            ], 422);
        }

        $examen = Examen::create([
            'session_id' => $validated['session_id'],
            'module_id' => $validated['module_id'],
            'creneau_id' => $validated['creneau_id'],
            'salle_id' => $validated['salle_id'],
            'duree_minutes' => $validated['duree_minutes'] ?? 90,
            'observations' => $validated['observations'] ?? null,
            'created_by' => auth()->id(),
            'statut' => 'planifie',
        ]);

        $examen->groupes()->attach($validated['groupe_ids']);

        return response()->json([
            'message' => 'Examen planifié avec succès.',
            'examen' => $examen->load(['module', 'creneau', 'salle', 'groupes']),
        ], 201);
    }

    public function show(Examen $examen): JsonResponse
    {
        return response()->json($examen->load([
            'module.specialite.filiere',
            'creneau.session',
            'salle',
            'groupes',
            'surveillants',
        ]));
    }

    public function update(Request $request, Examen $examen): JsonResponse
    {
        if ($examen->statut === 'termine') {
            return response()->json([
                'message' => 'Impossible de modifier un examen terminé.',
            ], 422);
        }

        $validated = $request->validate([
            'creneau_id' => 'sometimes|exists:creneaux,id',
            'salle_id' => 'sometimes|exists:salles,id',
            'duree_minutes' => 'sometimes|integer|min:30|max:240',
            'observations' => 'nullable|string',
            'groupe_ids' => 'sometimes|array|min:1',
            'groupe_ids.*' => 'exists:groupes,id',
        ]);

        // Vérifier les conflits si changement de créneau, salle ou groupes
        if (isset($validated['creneau_id']) || isset($validated['salle_id']) || isset($validated['groupe_ids'])) {
            $creneauId = $validated['creneau_id'] ?? $examen->creneau_id;
            $salleId = $validated['salle_id'] ?? $examen->salle_id;
            $groupeIds = $validated['groupe_ids'] ?? $examen->groupes->pluck('id')->toArray();

            $conflits = $this->conflitService->checkConflits($creneauId, $salleId, $groupeIds, $examen->id);

            if (!empty($conflits)) {
                return response()->json([
                    'message' => 'Des conflits ont été détectés.',
                    'conflits' => $conflits,
                ], 409);
            }
        }

        if (isset($validated['groupe_ids'])) {
            $examen->groupes()->sync($validated['groupe_ids']);
            unset($validated['groupe_ids']);
        }

        $examen->update($validated);

        return response()->json([
            'message' => 'Examen mis à jour.',
            'examen' => $examen->load(['module', 'creneau', 'salle', 'groupes']),
        ]);
    }

    public function destroy(Examen $examen): JsonResponse
    {
        if ($examen->statut === 'termine') {
            return response()->json([
                'message' => 'Impossible de supprimer un examen terminé.',
            ], 422);
        }

        $examen->delete();

        return response()->json([
            'message' => 'Examen supprimé.',
        ]);
    }

    public function confirmer(Examen $examen): JsonResponse
    {
        if ($examen->surveillants()->count() === 0) {
            return response()->json([
                'message' => 'Un examen doit avoir au moins un surveillant pour être confirmé.',
            ], 422);
        }

        $examen->update(['statut' => 'confirme']);

        return response()->json([
            'message' => 'Examen confirmé.',
            'examen' => $examen,
        ]);
    }

    public function annuler(Examen $examen): JsonResponse
    {
        $examen->update(['statut' => 'annule']);

        return response()->json([
            'message' => 'Examen annulé.',
            'examen' => $examen,
        ]);
    }

    public function conflits(): JsonResponse
    {
        $conflits = $this->conflitService->getAllConflits();
        return response()->json($conflits);
    }
}
