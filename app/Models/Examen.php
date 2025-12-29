<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Examen extends Model
{
    use HasFactory;

    protected $fillable = [
        'session_id',
        'module_id',
        'creneau_id',
        'salle_id',
        'duree_minutes',
        'statut',
        'observations',
        'created_by',
    ];

    protected $casts = [
        'duree_minutes' => 'integer',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(Session::class);
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    public function creneau(): BelongsTo
    {
        return $this->belongsTo(Creneau::class);
    }

    public function salle(): BelongsTo
    {
        return $this->belongsTo(Salle::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function groupes(): BelongsToMany
    {
        return $this->belongsToMany(Groupe::class, 'examen_groupe')
            ->withTimestamps();
    }

    public function surveillances(): HasMany
    {
        return $this->hasMany(Surveillance::class);
    }

    public function surveillants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'surveillances')
            ->withPivot(['role_surveillance', 'statut'])
            ->withTimestamps();
    }

    public function scopeActif($query)
    {
        return $query->whereIn('statut', ['planifie', 'confirme']);
    }
}
