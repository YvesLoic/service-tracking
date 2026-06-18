<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::middleware(['auth', 'active'])->group(function () {
    // Dashboard — accessible à tous les rôles
    Route::get('/dashboard', function () {
        return Inertia::render('Dashboard');
    })->middleware('verified')->name('dashboard');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Admin only
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        // Users management, settings, reports direction — Phase 1+
    });

    // Admin + Gestionnaire
    Route::middleware('role:admin,gestionnaire')->group(function () {
        // Clients, products, purchase orders, invoices, payments — Phase 1+
    });

    // Technicien (+ admin/gestionnaire)
    Route::middleware('role:admin,gestionnaire,technicien')->group(function () {
        // SAV tickets, warranties — Phase 3+
    });
});

require __DIR__.'/auth.php';
