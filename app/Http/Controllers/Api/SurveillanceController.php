<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Surveillance;
use App\Models\Examen;
use App\Models\User;
use App\Models\Indisponibilite;
use App\Services\ConflitDetectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SurveillanceController extends Controller
{
    public function __construct(
        protected ConflitDetectionService $conflitService
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $query = Surveillance::with(['examen.module', 'examen.creneau', 'examen.salle', 'enseignant']);

        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->has('examen_id')) {
            $query->where('examen_id', $request->examen_id);
        }

        if ($request->has('statut')) {
            $query->where('statut', $request->statut);
        }

        $surveillances = $query->get();

        return response()->json($surveillances);
    }

    public function mesSurveillances(Request $request): JsonResponse
    {
        $surveillances = Surveillance::where('user_id', auth()->id())
            ->with(['examen.module', 'examen.creneau', 'examen.salle'])
            ->whereHas('examen', function ($q) {
                $q->whereIn('statut', ['planifie', 'confirme']);
            })
            ->get();

        return response()->json($surveillances);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'examen_id' => 'required|exists:examens,id',
            'user_id' => 'required|exists:users,id',
            'role_surveillance' => 'required|in:principal,assistant',
        ]);

        $examen = Examen::find($validated['examen_id']);

        // Vérifier que l'utilisateur est enseignant
        $user = User::find($validated['user_id']);
        if (!$user->hasRole('enseignant')) {
            return response()->json([
                'message' => 'Seuls les enseignants peuvent être affectés à la surveillance.',
            ], 422);
        }

        // Vérifier les conflits
        $conflit = $this->conflitService->checkEnseignantConflit($examen->creneau_id, $validated['user_id']);
        if ($conflit) {
            return response()->json([
                'message' => $conflit['message'],
                'conflit' => $conflit,
            ], 409);
        }

        // Vérifier les indisponibilités
        $indispo = Indisponibilite::where('user_id', $validated['user_id'])
            ->where('statut', 'approuvee')
            ->whereHas('enseignant', function ($q) use ($examen) {
                // Simplification: on vérifie juste la date
            })
            ->where('date_debut', '<=', $examen->creneau->date)
            ->where('date_fin', '>=', $examen->creneau->date)
            ->exists();

        if ($indispo) {
            return response()->json([
                'message' => 'L\'enseignant est indisponible à cette date.',
            ], 422);
        }

        // Vérifier si déjà affecté
        $exists = Surveillance::where('examen_id', $validated['examen_id'])
            ->where('user_id', $validated['user_id'])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Cet enseignant est déjà affecté à cet examen.',
            ], 422);
        }

        $surveillance = Surveillance::create($validated);

        return response()->json([
            'message' => 'Surveillant affecté avec succès.',
            'surveillance' => $surveillance->load(['examen.module', 'enseignant']),
        ], 201);
    }

    public function destroy(Surveillance $surveillance): JsonResponse
    {
        $surveillance->delete();

        return response()->json([
            'message' => 'Affectation supprimée.',
        ]);
    }

    public function confirmer(Surveillance $surveillance): JsonResponse
    {
        if ($surveillance->user_id !== auth()->id()) {
            return response()->json([
                'message' => 'Vous ne pouvez confirmer que vos propres surveillances.',
            ], 403);
        }

        $surveillance->update(['statut' => 'confirme']);

        return response()->json([
            'message' => 'Surveillance confirmée.',
            'surveillance' => $surveillance,
        ]);
    }

    public function enseignantsDisponibles(Request $request): JsonResponse
    {
        $request->validate([
            'creneau_id' => 'required|exists:creneaux,id',
        ]);

        $creneauId = $request->creneau_id;

        // Enseignants non déjà affectés à ce créneau
        $enseignantsOccupes = Surveillance::whereHas('examen', function ($q) use ($creneauId) {
            $q->where('creneau_id', $creneauId)
                ->whereIn('statut', ['planifie', 'confirme']);
        })->pluck('user_id');

        $enseignants = User::role('enseignant')
            ->active()
            ->whereNotIn('id', $enseignantsOccupes)
            ->orderBy('name')
            ->get(['id', 'name', 'email']);

        return response()->json($enseignants);
    }

    public function chargeEnseignant(Request $request): JsonResponse
    {
        $request->validate([
            'session_id' => 'sometimes|exists:exam_sessions,id',
        ]);

        $query = Surveillance::query();

        if ($request->has('session_id')) {
            $query->whereHas('examen', function ($q) use ($request) {
                $q->where('session_id', $request->session_id);
            });
        }

        $charges = $query->selectRaw('user_id, COUNT(*) as nombre_surveillances')
            ->groupBy('user_id')
            ->with('enseignant:id,name,email')
            ->get()
            ->map(function ($item) {
                return [
                    'user_id' => $item->user_id,
                    'name' => $item->enseignant->name,
                    'email' => $item->enseignant->email,
                    'nombre_surveillances' => $item->nombre_surveillances,
                ];
            });

        return response()->json($charges);
    }
}
