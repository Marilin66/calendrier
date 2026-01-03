<?php

/**
 * Routes API du Calendrier Académique.
 *
 * Ce fichier définit toutes les routes de l'API REST, organisées en deux groupes :
 *
 * 1. Routes Admin (/api/admin/*) - Protégées par authentification Sanctum
 *    - Gestion des années académiques (CRUD)
 *    - Gestion des événements (CRUD)
 *    - Authentification (login/logout)
 *
 * 2. Routes Publiques (/api/public/*) - Accessibles sans authentification
 *    - Consultation des années académiques ouvertes
 *    - Consultation des événements
 *    - Export CSV des événements
 *
 * @package Routes
 */

use App\Http\Controllers\API\AcademicYearController;
use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\EventController;
use App\Http\Controllers\API\PublicController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes Administrateur
|--------------------------------------------------------------------------
|
| Ces routes sont préfixées par /api/admin et nécessitent une authentification.
| Le middleware 'throttle:5,1' sur le login limite les tentatives de connexion
| à 5 par minute pour prévenir les attaques par force brute.
|
*/

Route::prefix('admin')->group(function () {

    // Route de connexion avec protection anti-brute force
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:5,1')
        ->name('admin.login');

    // Routes protégées par authentification ET droits admin
    Route::middleware(['auth:sanctum', EnsureUserIsAdmin::class])->group(function () {

        // === Authentification ===
        Route::post('logout', [AuthController::class, 'logout'])
            ->name('admin.logout');
        Route::get('me', [AuthController::class, 'me'])
            ->name('admin.me');

        // === Années Académiques ===
        Route::controller(AcademicYearController::class)->group(function () {
            Route::get('years', 'index')
                ->name('admin.years.index');
            Route::post('years', 'store')
                ->name('admin.years.store');
            Route::get('years/{academicYear}', 'show')
                ->name('admin.years.show');
            Route::put('years/{academicYear}', 'update')
                ->name('admin.years.update');
            Route::delete('years/{academicYear}', 'destroy')
                ->name('admin.years.destroy');

            // Actions spéciales sur les années
            Route::post('years/{academicYear}/set-current', 'setCurrent')
                ->name('admin.years.set-current');
            Route::post('years/{academicYear}/toggle-open', 'toggleOpen')
                ->name('admin.years.toggle-open');
        });

        // === Événements ===
        Route::controller(EventController::class)->group(function () {
            Route::get('events', 'index')
                ->name('admin.events.index');
            Route::post('events', 'store')
                ->name('admin.events.store');
            Route::get('events/{event}', 'show')
                ->name('admin.events.show');
            Route::put('events/{event}', 'update')
                ->name('admin.events.update');
            Route::delete('events/{event}', 'destroy')
                ->name('admin.events.destroy');
        });
    });
});

/*
|--------------------------------------------------------------------------
| Routes Publiques
|--------------------------------------------------------------------------
|
| Ces routes sont accessibles sans authentification.
| Elles exposent uniquement les données des années académiques "ouvertes".
|
*/

Route::prefix('public')->group(function () {

    Route::controller(PublicController::class)->group(function () {
        // Liste des années académiques ouvertes
        Route::get('years', 'years')
            ->name('public.years');

        // Liste des événements (avec filtres)
        Route::get('events', 'events')
            ->name('public.events');

        // Export CSV des événements
        Route::get('events/csv', 'eventsCsv')
            ->name('public.events.csv');
    });
});
