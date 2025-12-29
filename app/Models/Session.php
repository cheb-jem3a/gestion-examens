<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Session extends Model
{
    use HasFactory;

    protected $table = 'exam_sessions';

    protected $fillable = [
        'nom',
        'type',
        'annee_universitaire',
        'semestre',
        'date_debut',
        'date_fin',
        'statut',
        'created_by',
    ];

    protected $casts = [
        'semestre' => 'integer',
        'date_debut' => 'date',
        'date_fin' => 'date',
    ];

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function creneaux(): HasMany
    {
        return $this->hasMany(Creneau::class);
    }

    public function examens(): HasMany
    {
        return $this->hasMany(Examen::class);
    }

    public function scopeActive($query)
    {
        return $query->whereIn('statut', ['planification', 'validee']);
    }
}
