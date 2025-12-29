<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Creneau;
use App\Models\Session;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CreneauController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Creneau::with('session');

        if ($request->has('session_id')) {
            $query->where('session_id', $request->session_id);
        }

        if ($request->has('date')) {
            $query->whereDate('date', $request->date);
        }

        $creneaux = $query->orderBy('date')->orderBy('heure_debut')->get();

        return response()->json($creneaux);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_id' => 'required|exists:exam_sessions,id',
            'date' => 'required|date',
            'heure_debut' => 'required|date_format:H:i',
            'heure_fin' => 'required|date_format:H:i|after:heure_debut',
        ]);

        // Vérifier que la date est dans la période de la session
        $session = Session::find($validated['session_id']);
        $date = $validated['date'];

        if ($date < $session->date_debut || $date > $session->date_fin) {
            return response()->json([
                'message' => 'La date doit être dans la période de la session.',
            ], 422);
        }

        // Vérifier les chevauchements
        $overlap = Creneau::where('session_id', $validated['session_id'])
            ->where('date', $validated['date'])
            ->where(function ($q) use ($validated) {
                $q->whereBetween('heure_debut', [$validated['heure_debut'], $validated['heure_fin']])
                    ->orWhereBetween('heure_fin', [$validated['heure_debut'], $validated['heure_fin']])
                    ->orWhere(function ($q2) use ($validated) {
                        $q2->where('heure_debut', '<=', $validated['heure_debut'])
                            ->where('heure_fin', '>=', $validated['heure_fin']);
                    });
            })
            ->exists();

        if ($overlap) {
            return response()->json([
                'message' => 'Ce créneau chevauche un créneau existant.',
            ], 422);
        }

        $creneau = Creneau::create($validated);

        return response()->json([
            'message' => 'Créneau créé avec succès.',
            'creneau' => $creneau,
        ], 201);
    }

    public function storeBulk(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'session_id' => 'required|exists:exam_sessions,id',
            'creneaux' => 'required|array',
            'creneaux.*.date' => 'required|date',
            'creneaux.*.heure_debut' => 'required|date_format:H:i',
            'creneaux.*.heure_fin' => 'required|date_format:H:i|after:creneaux.*.heure_debut',
        ]);

        $session = Session::find($validated['session_id']);
        $created = [];

        foreach ($validated['creneaux'] as $creneauData) {
            $creneauData['session_id'] = $validated['session_id'];

            // Skip if already exists
            $exists = Creneau::where('session_id', $validated['session_id'])
                ->where('date', $creneauData['date'])
                ->where('heure_debut', $creneauData['heure_debut'])
                ->exists();

            if (!$exists) {
                $created[] = Creneau::create($creneauData);
            }
        }

        return response()->json([
            'message' => count($created) . ' créneaux créés.',
            'creneaux' => $created,
        ], 201);
    }

    public function show(Creneau $creneau): JsonResponse
    {
        return response()->json($creneau->load(['session', 'examens.module', 'examens.salle']));
    }

    public function update(Request $request, Creneau $creneau): JsonResponse
    {
        if ($creneau->examens()->count() > 0) {
            return response()->json([
                'message' => 'Impossible de modifier un créneau avec des examens.',
            ], 422);
        }

        $validated = $request->validate([
            'date' => 'sometimes|date',
            'heure_debut' => 'sometimes|date_format:H:i',
            'heure_fin' => 'sometimes|date_format:H:i|after:heure_debut',
        ]);

        $creneau->update($validated);

        return response()->json([
            'message' => 'Créneau mis à jour.',
            'creneau' => $creneau,
        ]);
    }

    public function destroy(Creneau $creneau): JsonResponse
    {
        if ($creneau->examens()->count() > 0) {
            return response()->json([
                'message' => 'Impossible de supprimer un créneau avec des examens.',
            ], 422);
        }

        $creneau->delete();

        return response()->json([
            'message' => 'Créneau supprimé.',
        ]);
    }
}
