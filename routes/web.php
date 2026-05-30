<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\MedecinController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RendezVousController;
Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});
// Admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    // Gestion médecins
    Route::get('medecins',        [AdminController::class, 'gestionMedecins'])->name('medecins.index');
    Route::get('medecins/create', [AdminController::class, 'createMedecin'])->name('medecins.create');
    Route::post('medecins',       [AdminController::class, 'storeMedecin'])->name('medecins.store');
    Route::get('medecins/{medecin}/edit', [AdminController::class, 'editMedecin'])->name('medecins.edit');
    Route::put('medecins/{medecin}',      [AdminController::class, 'updateMedecin'])->name('medecins.update');
    Route::delete('medecins/{medecin}',   [AdminController::class, 'destroyMedecin'])->name('medecins.destroy');

    // Gestion patients
    Route::get('patients',                    [AdminController::class, 'gestionPatients'])->name('patients.index');
    Route::get('patients/{patient}/edit',     [AdminController::class, 'editPatient'])->name('patients.edit');
    Route::put('patients/{patient}',          [AdminController::class, 'updatePatient'])->name('patients.update');
    Route::delete('patients/{patient}',       [AdminController::class, 'destroyPatient'])->name('patients.destroy');

    // Gestion rendez-vous (vue globale)
    Route::get('rendezvous', [AdminController::class, 'gestionRendezVous'])->name('rendezvous.index');
});

// Médecin
Route::middleware(['auth', 'role:medecin'])->prefix('medecin')->name('medecin.')->group(function () {
    Route::get('planning',            [MedecinController::class, 'planning'])->name('planning');
    Route::get('planning/export-pdf', [MedecinController::class, 'exportPDF'])->name('planning.pdf');
});

// Patient : accès complet à ses propres RDV
// Médecin : accès en lecture + annulation de ses propres RDV (create/store bloqués dans le contrôleur)
// Admin   : accès total
Route::middleware(['auth', 'role:patient,medecin,admin'])->group(function () {
    // Doit être déclaré AVANT la resource route pour éviter le conflit avec {rendezvous}
    Route::get('rendezvous/creneaux-occupes', [RendezVousController::class, 'creneauxOccupes'])
        ->name('rendezvous.creneauxOccupes');

    Route::resource('rendezvous', RendezVousController::class)
        ->parameters(['rendezvous' => 'rendezvous']);
    Route::patch('rendezvous/{rendezvous}/statut',  [RendezVousController::class, 'updateStatut'])->name('rendezvous.updateStatut');
    Route::patch('rendezvous/{rendezvous}/valider', [RendezVousController::class, 'valider'])->name('rendezvous.valider');
});

require __DIR__.'/auth.php';
