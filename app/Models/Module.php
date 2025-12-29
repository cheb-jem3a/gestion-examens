<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Module extends Model
{
    use HasFactory;

    protected $fillable = [
        'specialite_id',
        'code',
        'nom',
        'coefficient',
        'semestre',
        'responsable_id',
    ];

    protected $casts = [
        'coefficient' => 'decimal:1',
        'semestre' => 'integer',
    ];

    public function specialite(): BelongsTo
    {
        return $this->belongsTo(Specialite::class);
    }

    public function responsable(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsable_id');
    }

    public function examens(): HasMany
    {
        return $this->hasMany(Examen::class);
    }
}
