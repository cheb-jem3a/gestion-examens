<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Groupe extends Model
{
    use HasFactory;

    protected $fillable = [
        'specialite_id',
        'nom',
        'effectif',
    ];

    protected $casts = [
        'effectif' => 'integer',
    ];

    public function specialite(): BelongsTo
    {
        return $this->belongsTo(Specialite::class);
    }

    public function etudiants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'groupe_user')
            ->withTimestamps();
    }

    public function examens(): BelongsToMany
    {
        return $this->belongsToMany(Examen::class, 'examen_groupe')
            ->withTimestamps();
    }
}
