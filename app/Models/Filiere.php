<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Filiere extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'nom',
        'cycle',
    ];

    protected $casts = [
        'cycle' => 'string',
    ];

    public function specialites(): HasMany
    {
        return $this->hasMany(Specialite::class);
    }
}
