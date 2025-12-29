<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Surveillance extends Model
{
    use HasFactory;

    protected $fillable = [
        'examen_id',
        'user_id',
        'role_surveillance',
        'statut',
    ];

    public function examen(): BelongsTo
    {
        return $this->belongsTo(Examen::class);
    }

    public function enseignant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopePrincipal($query)
    {
        return $query->where('role_surveillance', 'principal');
    }

    public function scopeAssistant($query)
    {
        return $query->where('role_surveillance', 'assistant');
    }
}
