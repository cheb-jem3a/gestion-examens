<?php

namespace App\Services;

use App\Models\Examen;
use App\Models\Surveillance;
use Illuminate\Support\Collection;

class ConflitDetectionService
{
    /**
     * Vérifie les conflits pour un nouvel examen ou une modification
     */
    public function checkConflits(int $creneauId, int $salleId, array $groupeIds, ?int $excludeExamenId = null): array
    {
        $conflits = [];

        // 1. Conflit de salle
        $salleConflit = $this->checkSalleConflit($creneauId, $salleId, $excludeExamenId);
        if ($salleConflit) {
            $conflits['salle'] = $salleConflit;
        }

        // 2. Conflit de groupes
        $groupesConflits = $this->checkGroupesConflits($creneauId, $groupeIds, $excludeExamenId);
        if (!empty($groupesConflits)) {
            $conflits['groupes'] = $groupesConflits;
        }

        return $conflits;
    }

    /**
     * Vérifie si la salle est déjà occupée pour ce créneau
     */
    public function checkSalleConflit(int $creneauId, int $salleId, ?int $excludeExamenId = null): ?array
    {
        $query = Examen::where('creneau_id', $creneauId)
            ->where('salle_id', $salleId)
            ->whereIn('statut', ['planifie', 'confirme']);

        if ($excludeExamenId) {
            $query->where('id', '!=', $excludeExamenId);
        }

        $examen = $query->with(['module', 'salle'])->first();

        if ($examen) {
            return [
                'type' => 'salle',
                'message' => "La salle {$examen->salle->nom} est déjà utilisée pour l'examen de {$examen->module->nom}",
                'examen_id' => $examen->id,
            ];
        }

        return null;
    }

    /**
     * Vérifie si des groupes ont déjà un examen à ce créneau
     */
    public function checkGroupesConflits(int $creneauId, array $groupeIds, ?int $excludeExamenId = null): array
    {
        $conflits = [];

        $query = Examen::where('creneau_id', $creneauId)
            ->whereIn('statut', ['planifie', 'confirme'])
            ->whereHas('groupes', function ($q) use ($groupeIds) {
                $q->whereIn('groupes.id', $groupeIds);
            });

        if ($excludeExamenId) {
            $query->where('id', '!=', $excludeExamenId);
        }

        $examens = $query->with(['module', 'groupes'])->get();

        foreach ($examens as $examen) {
            $groupesEnConflit = $examen->groupes->whereIn('id', $groupeIds);

            foreach ($groupesEnConflit as $groupe) {
                $conflits[] = [
                    'type' => 'groupe',
                    'message' => "Le groupe {$groupe->nom} a déjà l'examen de {$examen->module->nom}",
                    'groupe_id' => $groupe->id,
                    'examen_id' => $examen->id,
                ];
            }
        }

        return $conflits;
    }

    /**
     * Vérifie si un enseignant est disponible pour un créneau
     */
    public function checkEnseignantConflit(int $creneauId, int $userId, ?int $excludeExamenId = null): ?array
    {
        // Vérifier si l'enseignant surveille déjà un examen à ce créneau
        $query = Surveillance::whereHas('examen', function ($q) use ($creneauId, $excludeExamenId) {
            $q->where('creneau_id', $creneauId)
                ->whereIn('statut', ['planifie', 'confirme']);

            if ($excludeExamenId) {
                $q->where('id', '!=', $excludeExamenId);
            }
        })->where('user_id', $userId);

        $surveillance = $query->with(['examen.module', 'enseignant'])->first();

        if ($surveillance) {
            return [
                'type' => 'enseignant',
                'message' => "{$surveillance->enseignant->name} surveille déjà l'examen de {$surveillance->examen->module->nom}",
                'user_id' => $userId,
                'examen_id' => $surveillance->examen_id,
            ];
        }

        return null;
    }

    /**
     * Récupère tous les conflits actuels du système
     */
    public function getAllConflits(): array
    {
        $conflits = [
            'salles' => $this->getAllSalleConflits(),
            'groupes' => $this->getAllGroupeConflits(),
            'enseignants' => $this->getAllEnseignantConflits(),
        ];

        return $conflits;
    }

    protected function getAllSalleConflits(): array
    {
        // Trouver les salles avec plusieurs examens au même créneau
        $conflits = [];

        $examens = Examen::whereIn('statut', ['planifie', 'confirme'])
            ->with(['module', 'salle', 'creneau'])
            ->get()
            ->groupBy(function ($examen) {
                return $examen->creneau_id . '-' . $examen->salle_id;
            })
            ->filter(function ($group) {
                return $group->count() > 1;
            });

        foreach ($examens as $group) {
            $conflits[] = [
                'salle' => $group->first()->salle->nom,
                'creneau' => $group->first()->creneau->date->format('Y-m-d') . ' ' . $group->first()->creneau->heure_debut,
                'examens' => $group->map(fn($e) => [
                    'id' => $e->id,
                    'module' => $e->module->nom,
                ])->values(),
            ];
        }

        return $conflits;
    }

    protected function getAllGroupeConflits(): array
    {
        $conflits = [];

        $examens = Examen::whereIn('statut', ['planifie', 'confirme'])
            ->with(['module', 'creneau', 'groupes'])
            ->get();

        $groupeCreneaux = [];

        foreach ($examens as $examen) {
            foreach ($examen->groupes as $groupe) {
                $key = $groupe->id . '-' . $examen->creneau_id;

                if (!isset($groupeCreneaux[$key])) {
                    $groupeCreneaux[$key] = [
                        'groupe' => $groupe->nom,
                        'creneau' => $examen->creneau->date->format('Y-m-d') . ' ' . $examen->creneau->heure_debut,
                        'examens' => [],
                    ];
                }

                $groupeCreneaux[$key]['examens'][] = [
                    'id' => $examen->id,
                    'module' => $examen->module->nom,
                ];
            }
        }

        foreach ($groupeCreneaux as $data) {
            if (count($data['examens']) > 1) {
                $conflits[] = $data;
            }
        }

        return $conflits;
    }

    protected function getAllEnseignantConflits(): array
    {
        $conflits = [];

        $surveillances = Surveillance::whereHas('examen', function ($q) {
            $q->whereIn('statut', ['planifie', 'confirme']);
        })
            ->with(['enseignant', 'examen.module', 'examen.creneau'])
            ->get()
            ->groupBy(function ($s) {
                return $s->user_id . '-' . $s->examen->creneau_id;
            })
            ->filter(function ($group) {
                return $group->count() > 1;
            });

        foreach ($surveillances as $group) {
            $conflits[] = [
                'enseignant' => $group->first()->enseignant->name,
                'creneau' => $group->first()->examen->creneau->date->format('Y-m-d') . ' ' . $group->first()->examen->creneau->heure_debut,
                'examens' => $group->map(fn($s) => [
                    'id' => $s->examen_id,
                    'module' => $s->examen->module->nom,
                ])->values(),
            ];
        }

        return $conflits;
    }
}
