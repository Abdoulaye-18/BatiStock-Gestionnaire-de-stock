<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CategorieController;
use App\Http\Controllers\EntrepotController;
use App\Http\Controllers\FournisseurController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\MouvementController;
use App\Http\Controllers\ChantierController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\DemandeController;
use App\Http\Controllers\CommandeController;
use App\Http\Controllers\LivraisonController;
use App\Http\Controllers\LivreurController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\RapportController;
use App\Http\Controllers\VehiculeController;
use App\Http\Controllers\RecommandationController;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin'       => Route::has('login'),
        'laravelVersion' => Application::VERSION,
        'phpVersion'     => PHP_VERSION,
    ]);
});

Route::middleware(['auth', 'verified', 'role:admin,gestionnaire,chantier,controle'])->group(function () {

    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::patch('/notifications/lues', [NotificationController::class, 'toutLire'])->name('notifications.lues');
    Route::patch('/notifications/{id}/lue', [NotificationController::class, 'lire'])->name('notifications.lire');
    Route::get('/chantiers', [ChantierController::class, 'index'])->name('chantiers.index');
    Route::get('/demandes', [DemandeController::class, 'index'])->name('demandes.index');

    Route::middleware('role:admin,gestionnaire,chantier')->group(function () {
    Route::post('/chantiers', [ChantierController::class, 'store'])->name('chantiers.store');
    Route::put('/chantiers/{chantier}', [ChantierController::class, 'update'])->name('chantiers.update');
});
    // Lecture : gestionnaire, contrôle, admin
    Route::middleware('role:admin,gestionnaire,controle')->group(function () {
    Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
    Route::get('/stocks', [StockController::class, 'index'])->name('stocks.index');
    Route::get('/categories', [CategorieController::class, 'index'])->name('categories.index');
    Route::get('/entrepots', [EntrepotController::class, 'index'])->name('entrepots.index');
    Route::get('/mouvements', [MouvementController::class, 'index'])->name('mouvements.index');
    Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
    Route::get('/commandes', [CommandeController::class, 'index'])->name('commandes.index');
    Route::get('/livraisons', [LivraisonController::class, 'index'])->name('livraisons.index');
    Route::get('/livreurs', [LivreurController::class, 'index'])->name('livreurs.index');
    Route::get('/recommandations', [RecommandationController::class, 'index'])->name('recommandations.index');
    Route::get('/recommandations/export', [RecommandationController::class, 'exporter'])->name('recommandations.export');
    Route::get('/rapports', [RapportController::class, 'index'])->name('rapports.index');
    Route::get('/rapports/export', [RapportController::class, 'export'])->name('rapports.export');
    Route::get('/vehicules', [VehiculeController::class, 'index'])->name('vehicules.index');

    });

    // Écriture sur le stock : gestionnaire, admin
    Route::middleware('role:admin,gestionnaire')->group(function () {
    Route::resource('articles', ArticleController::class)->only(['store', 'update']);
    Route::patch('/articles/{article}/statut', [ArticleController::class, 'toggle'])->name('articles.toggle');

    Route::resource('categories', CategorieController::class)
        ->only(['store', 'update', 'destroy'])
        ->parameters(['categories' => 'categorie']);

    Route::resource('entrepots', EntrepotController::class)->only(['store', 'update', 'destroy']);
    Route::resource('fournisseurs', FournisseurController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('/mouvements/entree', [MouvementController::class, 'entree'])->name('mouvements.entree');
    Route::post('/mouvements/sortie', [MouvementController::class, 'sortie'])->name('mouvements.sortie');
    Route::post('/mouvements/ajustement', [MouvementController::class, 'ajustement'])->name('mouvements.ajustement');
    Route::post('/mouvements/transfert', [MouvementController::class, 'transfert'])->name('mouvements.transfert');
    Route::resource('clients', ClientController::class)->only(['store', 'update', 'destroy']);
    Route::delete('/chantiers/{chantier}', [ChantierController::class, 'destroy'])->name('chantiers.destroy');
    Route::post('/commandes', [CommandeController::class, 'store'])->name('commandes.store');
    Route::put('/commandes/{commande}', [CommandeController::class, 'update'])->name('commandes.update');
    Route::patch('/commandes/{commande}/confirmer', [CommandeController::class, 'confirmer'])->name('commandes.confirmer');
    Route::patch('/commandes/{commande}/preparer', [CommandeController::class, 'preparer'])->name('commandes.preparer');
    Route::patch('/commandes/{commande}/annuler', [CommandeController::class, 'annuler'])->name('commandes.annuler');
    Route::post('/livraisons', [LivraisonController::class, 'store'])->name('livraisons.store');
    Route::patch('/livraisons/{livraison}/confirmer', [LivraisonController::class, 'confirmer'])->name('livraisons.confirmer');
    Route::resource('livreurs', LivreurController::class)->only(['store', 'update', 'destroy']);
    Route::resource('vehicules', VehiculeController::class)->only(['store', 'update', 'destroy']);
    Route::patch('/livraisons/{livraison}/affectation', [LivraisonController::class, 'reaffecter'])->name('livraisons.reaffecter');
        Route::patch('/livraisons/{livraison}/charger', [LivraisonController::class, 'charger'])->name('livraisons.charger');
    Route::patch('/livraisons/{livraison}/retour-stock', [LivraisonController::class, 'retournerEnStock'])->name('livraisons.retour-stock');
    Route::patch('/livraisons/{livraison}/reprogrammer', [LivraisonController::class, 'reprogrammer'])->name('livraisons.reprogrammer');

    });

    // Administration
    Route::middleware('role:admin')->group(function () {
        // Route::resource('/utilisateurs', ...)
        Route::get('/utilisateurs', [UserController::class, 'index'])->name('users.index');
        Route::post('/utilisateurs', [UserController::class, 'store'])->name('users.store');
        Route::put('/utilisateurs/{user}', [UserController::class, 'update'])->name('users.update');
        Route::patch('/utilisateurs/{user}/statut', [UserController::class, 'basculer'])->name('users.statut');
        Route::patch('/utilisateurs/{user}/mot-de-passe', [UserController::class, 'reinitialiser'])->name('users.mot-de-passe');
        Route::get('/journal', [JournalController::class, 'index'])->name('journal.index');
        Route::get('/journal/export', [JournalController::class, 'export'])->name('journal.export');
    });

    Route::middleware('role:admin,chantier')->group(function () {
        Route::post('/demandes', [DemandeController::class, 'store'])->name('demandes.store');
    });

    Route::middleware('role:admin,controle')->group(function () {
        Route::patch('/demandes/{demande}/approuver', [DemandeController::class, 'approuver'])->name('demandes.approuver');
        Route::patch('/demandes/{demande}/refuser', [DemandeController::class, 'refuser'])->name('demandes.refuser');
    });

    Route::middleware('role:admin,gestionnaire')->group(function () {
        Route::patch('/demandes/{demande}/preparer', [DemandeController::class, 'preparer'])->name('demandes.preparer');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    // Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
