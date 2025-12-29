<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Salle extends Model
{
    use HasFactory;

    protected $fillable = [
        'nom',
        'batiment',
        'capacite',
        'type',
        'equipements',
        'is_active',
    ];

    protected $casts = [
        'capacite' => 'integer',
        'equipements' => 'array',
        'is_active' => 'boolean',
    ];

    public function examens(): HasMany
    {
        return $this->hasMany(Examen::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDisponible($query, $creneauId)
    {
        return $query->active()
            ->whereDoesntHave('examens', function ($q) use ($creneauId) {
                $q->where('creneau_id', $creneauId)
                    ->whereIn('statut', ['planifie', 'confirme']);
            });
    }
}
