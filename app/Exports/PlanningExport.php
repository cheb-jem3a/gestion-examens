<?php

namespace App\Exports;

use App\Models\Examen;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PlanningExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    public function __construct(
        protected int $sessionId
    ) {
    }

    public function collection()
    {
        return Examen::where('session_id', $this->sessionId)
            ->with(['module.specialite', 'creneau', 'salle', 'groupes'])
            ->get()
            ->sortBy(function ($examen) {
                return $examen->creneau->date->format('Y-m-d') . ' ' . $examen->creneau->heure_debut;
            });
    }

    public function headings(): array
    {
        return [
            'Date',
            'Heure Début',
            'Heure Fin',
            'Module',
            'Spécialité',
            'Salle',
            'Groupes',
            'Durée (min)',
            'Statut',
        ];
    }

    public function map($examen): array
    {
        return [
            $examen->creneau->date->format('d/m/Y'),
            $examen->creneau->heure_debut,
            $examen->creneau->heure_fin,
            $examen->module->nom,
            $examen->module->specialite->nom,
            $examen->salle->nom,
            $examen->groupes->pluck('nom')->join(', '),
            $examen->duree_minutes,
            $examen->statut,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
