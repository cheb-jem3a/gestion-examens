<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::create([
            'name' => 'Administrateur',
            'email' => 'admin@univ-tlemcen.dz',
            'password' => Hash::make('imama13'),
            'telephone' => '0550000000',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $admin->assignRole('admin');

        // Create a test secretaire
        $secretaire = User::create([
            'name' => 'Secrétaire Test',
            'email' => 'secretaire@univ-tlemcen.dz',
            'password' => Hash::make('imama13'),
            'telephone' => '0550000001',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $secretaire->assignRole('secretaire');

        // Create a test enseignant
        $enseignant = User::create([
            'name' => 'Enseignant Test',
            'email' => 'enseignant@univ-tlemcen.dz',
            'password' => Hash::make('imama13'),
            'telephone' => '0550000002',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $enseignant->assignRole('enseignant');

        // Create a test etudiant
        $etudiant = User::create([
            'name' => 'Étudiant Test',
            'email' => 'etudiant@univ-tlemcen.dz',
            'password' => Hash::make('imama13'),
            'telephone' => '0550000003',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $etudiant->assignRole('etudiant');
    }
}
