<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create roles
        $roles = ['admin', 'secretaire', 'enseignant', 'etudiant'];

        foreach ($roles as $role) {
            Role::create(['name' => $role]);
        }

        // Create permissions
        $permissions = [
            // Users
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',

            // Filieres
            'filieres.view',
            'filieres.create',
            'filieres.edit',
            'filieres.delete',

            // Specialites
            'specialites.view',
            'specialites.create',
            'specialites.edit',
            'specialites.delete',

            // Modules
            'modules.view',
            'modules.create',
            'modules.edit',
            'modules.delete',

            // Salles
            'salles.view',
            'salles.create',
            'salles.edit',
            'salles.delete',

            // Sessions
            'sessions.view',
            'sessions.create',
            'sessions.edit',
            'sessions.delete',
            'sessions.validate',

            // Examens
            'examens.view',
            'examens.create',
            'examens.edit',
            'examens.delete',
            'examens.confirm',

            // Surveillances
            'surveillances.view',
            'surveillances.assign',
            'surveillances.confirm',

            // Indisponibilites
            'indisponibilites.view',
            'indisponibilites.create',
            'indisponibilites.approve',

            // Exports
            'exports.pdf',
            'exports.excel',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Assign permissions to roles
        $admin = Role::findByName('admin');
        $admin->givePermissionTo(Permission::all());

        $secretaire = Role::findByName('secretaire');
        $secretaire->givePermissionTo([
            'filieres.view',
            'specialites.view',
            'modules.view',
            'salles.view',
            'salles.create',
            'salles.edit',
            'sessions.view',
            'sessions.create',
            'sessions.edit',
            'examens.view',
            'examens.create',
            'examens.edit',
            'examens.delete',
            'surveillances.view',
            'surveillances.assign',
            'indisponibilites.view',
            'exports.pdf',
            'exports.excel',
        ]);

        $enseignant = Role::findByName('enseignant');
        $enseignant->givePermissionTo([
            'examens.view',
            'surveillances.view',
            'surveillances.confirm',
            'indisponibilites.view',
            'indisponibilites.create',
            'exports.pdf',
            'exports.excel',
        ]);

        $etudiant = Role::findByName('etudiant');
        $etudiant->givePermissionTo([
            'examens.view',
            'exports.pdf',
        ]);
    }
}
