<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\FiliereController;
use App\Http\Controllers\Api\SpecialiteController;
use App\Http\Controllers\Api\GroupeController;
use App\Http\Controllers\Api\ModuleController;
use App\Http\Controllers\Api\SalleController;
use App\Http\Controllers\Api\SessionController;
use App\Http\Controllers\Api\CreneauController;
use App\Http\Controllers\Api\ExamenController;
use App\Http\Controllers\Api\SurveillanceController;
use App\Http\Controllers\Api\IndisponibiliteController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ExportController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Routes publiques (authentification)
Route::prefix('auth')->group(function () {
    Route::post('login', [AuthController::class, 'login']);
});

// Routes protégées
Route::middleware('auth:sanctum')->group(function () {

    // Authentification
    Route::prefix('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('profile', [AuthController::class, 'updateProfile']);
        Route::put('password', [AuthController::class, 'changePassword']);
    });

    // Notifications (tous les utilisateurs)
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('unread-count', [NotificationController::class, 'unreadCount']);
        Route::put('{notification}/read', [NotificationController::class, 'markAsRead']);
        Route::put('read-all', [NotificationController::class, 'markAllAsRead']);
        Route::delete('{notification}', [NotificationController::class, 'destroy']);
    });

    // Exports personnels (tous les utilisateurs)
    Route::get('export/mon-planning/pdf', [ExportController::class, 'monPlanningPdf']);

    // Routes Admin uniquement
    Route::middleware('role:admin')->group(function () {
        // Gestion des utilisateurs
        Route::apiResource('users', UserController::class);
        Route::get('users-enseignants', [UserController::class, 'enseignants']);
        Route::get('roles', [UserController::class, 'roles']);

        // Validation des sessions
        Route::put('sessions/{session}/valider', [SessionController::class, 'valider']);
        Route::put('sessions/{session}/terminer', [SessionController::class, 'terminer']);

        // Approbation des indisponibilités
        Route::put('indisponibilites/{indisponibilite}/approuver', [IndisponibiliteController::class, 'approuver']);
        Route::put('indisponibilites/{indisponibilite}/refuser', [IndisponibiliteController::class, 'refuser']);
        Route::get('indisponibilites/en-attente', [IndisponibiliteController::class, 'enAttente']);
    });

    // Routes Admin + Secrétaire
    Route::middleware('role:admin|secretaire')->group(function () {
        // Filières
        Route::apiResource('filieres', FiliereController::class);
        Route::get('filieres/{filiere}/specialites', [FiliereController::class, 'specialites']);

        // Spécialités
        Route::apiResource('specialites', SpecialiteController::class);
        Route::get('specialites/{specialite}/groupes', [SpecialiteController::class, 'groupes']);
        Route::get('specialites/{specialite}/modules', [SpecialiteController::class, 'modules']);

        // Groupes
        Route::apiResource('groupes', GroupeController::class);
        Route::post('groupes/{groupe}/etudiants', [GroupeController::class, 'addEtudiants']);
        Route::delete('groupes/{groupe}/etudiants/{userId}', [GroupeController::class, 'removeEtudiant']);

        // Modules
        Route::apiResource('modules', ModuleController::class);

        // Salles
        Route::apiResource('salles', SalleController::class);
        Route::get('salles-disponibles', [SalleController::class, 'disponibles']);
        Route::get('batiments', [SalleController::class, 'batiments']);

        // Sessions
        Route::apiResource('sessions', SessionController::class);
        Route::put('sessions/{session}/publier', [SessionController::class, 'publier']);
        Route::get('sessions/{session}/creneaux', [SessionController::class, 'creneaux']);
        Route::get('annees-universitaires', [SessionController::class, 'anneesUniversitaires']);

        // Créneaux
        Route::apiResource('creneaux', CreneauController::class);
        Route::post('creneaux/bulk', [CreneauController::class, 'storeBulk']);

        // Examens
        Route::apiResource('examens', ExamenController::class);
        Route::put('examens/{examen}/confirmer', [ExamenController::class, 'confirmer']);
        Route::put('examens/{examen}/annuler', [ExamenController::class, 'annuler']);
        Route::get('examens-conflits', [ExamenController::class, 'conflits']);

        // Surveillances
        Route::get('surveillances', [SurveillanceController::class, 'index']);
        Route::post('surveillances', [SurveillanceController::class, 'store']);
        Route::delete('surveillances/{surveillance}', [SurveillanceController::class, 'destroy']);
        Route::get('surveillances/enseignants-disponibles', [SurveillanceController::class, 'enseignantsDisponibles']);
        Route::get('surveillances/charge', [SurveillanceController::class, 'chargeEnseignant']);

        // Exports administratifs
        Route::prefix('export')->group(function () {
            Route::get('planning/pdf', [ExportController::class, 'planningPdf']);
            Route::get('planning/excel', [ExportController::class, 'planningExcel']);
            Route::get('surveillances/pdf', [ExportController::class, 'surveillancesPdf']);
            Route::get('surveillances/excel', [ExportController::class, 'surveillancesExcel']);
            Route::get('convocation/pdf', [ExportController::class, 'convocationPdf']);
        });
    });

    // Routes Enseignant
    Route::middleware('role:admin|secretaire|enseignant')->group(function () {
        // Mes surveillances
        Route::get('mes-surveillances', [SurveillanceController::class, 'mesSurveillances']);
        Route::put('surveillances/{surveillance}/confirmer', [SurveillanceController::class, 'confirmer']);

        // Indisponibilités
        Route::apiResource('indisponibilites', IndisponibiliteController::class);
    });

    // Routes lecture seule (tous les authentifiés)
    Route::get('filieres', [FiliereController::class, 'index']);
    Route::get('filieres/{filiere}', [FiliereController::class, 'show']);
    Route::get('specialites', [SpecialiteController::class, 'index']);
    Route::get('modules', [ModuleController::class, 'index']);
    Route::get('salles', [SalleController::class, 'index']);
    Route::get('sessions', [SessionController::class, 'index']);
    Route::get('sessions/{session}', [SessionController::class, 'show']);
    Route::get('examens', [ExamenController::class, 'index']);
    Route::get('examens/{examen}', [ExamenController::class, 'show']);
});
