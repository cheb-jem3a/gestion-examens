<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'telephone',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    // Relations
    public function groupes(): BelongsToMany
    {
        return $this->belongsToMany(Groupe::class, 'groupe_user')
            ->withTimestamps();
    }

    public function surveillances(): HasMany
    {
        return $this->hasMany(Surveillance::class);
    }

    public function indisponibilites(): HasMany
    {
        return $this->hasMany(Indisponibilite::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function modulesResponsable(): HasMany
    {
        return $this->hasMany(Module::class, 'responsable_id');
    }

    public function sessionsCreees(): HasMany
    {
        return $this->hasMany(Session::class, 'created_by');
    }

    public function examensCreees(): HasMany
    {
        return $this->hasMany(Examen::class, 'created_by');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeEnseignants($query)
    {
        return $query->role('enseignant');
    }

    public function scopeEtudiants($query)
    {
        return $query->role('etudiant');
    }

    // Helpers
    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isSecretaire(): bool
    {
        return $this->hasRole('secretaire');
    }

    public function isEnseignant(): bool
    {
        return $this->hasRole('enseignant');
    }

    public function isEtudiant(): bool
    {
        return $this->hasRole('etudiant');
    }

    public function canManageExamens(): bool
    {
        return $this->hasAnyRole(['admin', 'secretaire']);
    }
}
