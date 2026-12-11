<?php

use App\Http\Controllers\Api\Livreur\AuthController;
use App\Http\Controllers\Api\Livreur\LivraisonController;
use App\Http\Controllers\Api\Livreur\NotificationController;
use Illuminate\Support\Facades\Route;

// Application mobile du livreur (PWA) : authentification par jeton Sanctum
Route::prefix('livreur')->group(function () {
    Route::post('/connexion', [AuthController::class, 'login'])->middleware('throttle:6,1');

    Route::middleware(['auth:sanctum', 'role:livreur'])->group(function () {
        Route::post('/deconnexion', [AuthController::class, 'logout']);
        Route::get('/moi', [AuthController::class, 'moi']);
        Route::post('/mot-de-passe', [AuthController::class, 'motDePasse']);
        Route::patch('/disponibilite', [AuthController::class, 'disponibilite']);

        Route::get('/livraisons', [LivraisonController::class, 'index']);
        Route::get('/livraisons/{livraison}', [LivraisonController::class, 'show']);
        Route::post('/livraisons/{livraison}/demarrer', [LivraisonController::class, 'demarrer']);
        Route::post('/livraisons/{livraison}/terminer', [LivraisonController::class, 'terminer']);
        Route::post('/livraisons/{livraison}/echec', [LivraisonController::class, 'echec']);
        Route::post('/livraisons/{livraison}/reporter', [LivraisonController::class, 'reporter']);
        Route::post('/livraisons/{livraison}/preuve', [LivraisonController::class, 'preuve']);

        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/lues', [NotificationController::class, 'toutLire']);
    });
});