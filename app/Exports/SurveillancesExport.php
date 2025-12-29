<?php

namespace App\Exports;

use App\Models\Surveillance;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SurveillancesExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    public function __construct(
        protected int $sessionId
    ) {
    }

    public function collection()
    {
        return Surveillance::whereHas('examen', function ($q) {
            $q->where('session_id', $this->sessionId);
        })
            ->with(['enseignant', 'examen.module', 'examen.creneau', 'examen.salle'])
            ->get()
            ->sortBy(function ($s) {
                return $s->examen->creneau->date->format('Y-m-d') . ' ' . $s->examen->creneau->heure_debut . ' ' . $s->enseignant->name;
            });
    }

    public function headings(): array
    {
        return [
            'Enseignant',
            'Email',
            'Date',
            'Heure',
            'Module',
            'Salle',
            'Rôle',
            'Statut',
        ];
    }

    public function map($surveillance): array
    {
        return [
            $surveillance->enseignant->name,
            $surveillance->enseignant->email,
            $surveillance->examen->creneau->date->format('d/m/Y'),
            $surveillance->examen->creneau->heure_debut . ' - ' . $surveillance->examen->creneau->heure_fin,
            $surveillance->examen->module->nom,
            $surveillance->examen->salle->nom,
            $surveillance->role_surveillance === 'principal' ? 'Principal' : 'Assistant',
            $surveillance->statut,
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
