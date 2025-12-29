<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Session;
use App\Models\Examen;
use App\Models\Surveillance;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\PlanningExport;
use App\Exports\SurveillancesExport;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ExportController extends Controller
{
    public function planningPdf(Request $request)
    {
        $request->validate([
            'session_id' => 'required|exists:exam_sessions,id',
        ]);

        $session = Session::with([
            'examens.module.specialite',
            'examens.creneau',
            'examens.salle',
            'examens.groupes',
        ])->find($request->session_id);

        $examens = $session->examens->sortBy(function ($examen) {
            return $examen->creneau->date->format('Y-m-d') . ' ' . $examen->creneau->heure_debut;
        });

        $pdf = Pdf::loadView('exports.planning', [
            'session' => $session,
            'examens' => $examens,
        ]);

        return $pdf->download("planning-{$session->nom}.pdf");
    }

    public function planningExcel(Request $request)
    {
        $request->validate([
            'session_id' => 'required|exists:exam_sessions,id',
        ]);

        $session = Session::find($request->session_id);

        return Excel::download(
            new PlanningExport($request->session_id),
            "planning-{$session->nom}.xlsx"
        );
    }

    public function surveillancesPdf(Request $request)
    {
        $request->validate([
            'session_id' => 'required|exists:exam_sessions,id',
        ]);

        $session = Session::find($request->session_id);

        $surveillances = Surveillance::whereHas('examen', function ($q) use ($request) {
            $q->where('session_id', $request->session_id);
        })
            ->with(['enseignant', 'examen.module', 'examen.creneau', 'examen.salle'])
            ->get()
            ->sortBy(function ($s) {
                return $s->examen->creneau->date->format('Y-m-d') . ' ' . $s->examen->creneau->heure_debut;
            });

        $pdf = Pdf::loadView('exports.surveillances', [
            'session' => $session,
            'surveillances' => $surveillances,
        ]);

        return $pdf->download("surveillances-{$session->nom}.pdf");
    }

    public function surveillancesExcel(Request $request)
    {
        $request->validate([
            'session_id' => 'required|exists:exam_sessions,id',
        ]);

        $session = Session::find($request->session_id);

        return Excel::download(
            new SurveillancesExport($request->session_id),
            "surveillances-{$session->nom}.xlsx"
        );
    }

    public function convocationPdf(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'session_id' => 'required|exists:exam_sessions,id',
        ]);

        $surveillances = Surveillance::where('user_id', $request->user_id)
            ->whereHas('examen', function ($q) use ($request) {
                $q->where('session_id', $request->session_id)
                    ->whereIn('statut', ['planifie', 'confirme']);
            })
            ->with(['enseignant', 'examen.module', 'examen.creneau', 'examen.salle'])
            ->get()
            ->sortBy(function ($s) {
                return $s->examen->creneau->date->format('Y-m-d') . ' ' . $s->examen->creneau->heure_debut;
            });

        if ($surveillances->isEmpty()) {
            return response()->json([
                'message' => 'Aucune surveillance trouvée.',
            ], 404);
        }

        $session = Session::find($request->session_id);
        $enseignant = $surveillances->first()->enseignant;

        $pdf = Pdf::loadView('exports.convocation', [
            'session' => $session,
            'enseignant' => $enseignant,
            'surveillances' => $surveillances,
        ]);

        return $pdf->download("convocation-{$enseignant->name}-{$session->nom}.pdf");
    }

    public function monPlanningPdf(Request $request)
    {
        $user = auth()->user();

        // Pour un étudiant: examens de ses groupes
        if ($user->isEtudiant()) {
            $groupeIds = $user->groupes->pluck('id');

            $examens = Examen::whereHas('groupes', function ($q) use ($groupeIds) {
                $q->whereIn('groupes.id', $groupeIds);
            })
                ->whereIn('statut', ['planifie', 'confirme'])
                ->with(['module', 'creneau', 'salle'])
                ->get()
                ->sortBy(function ($e) {
                    return $e->creneau->date->format('Y-m-d') . ' ' . $e->creneau->heure_debut;
                });

            $pdf = Pdf::loadView('exports.planning_etudiant', [
                'user' => $user,
                'examens' => $examens,
            ]);

            return $pdf->download("mon-planning-examens.pdf");
        }

        // Pour un enseignant: ses surveillances
        if ($user->isEnseignant()) {
            $surveillances = Surveillance::where('user_id', $user->id)
                ->whereHas('examen', function ($q) {
                    $q->whereIn('statut', ['planifie', 'confirme']);
                })
                ->with(['examen.module', 'examen.creneau', 'examen.salle'])
                ->get()
                ->sortBy(function ($s) {
                    return $s->examen->creneau->date->format('Y-m-d') . ' ' . $s->examen->creneau->heure_debut;
                });

            $pdf = Pdf::loadView('exports.planning_enseignant', [
                'user' => $user,
                'surveillances' => $surveillances,
            ]);

            return $pdf->download("mes-surveillances.pdf");
        }

        return response()->json(['message' => 'Non autorisé.'], 403);
    }
}
