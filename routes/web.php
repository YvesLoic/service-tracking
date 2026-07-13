<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\CostAnalysisController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DirectionController;
use App\Http\Controllers\SlaConfigController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavReportController;
use App\Http\Controllers\SavTicketController;
use App\Http\Controllers\WarrantyController;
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
    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware('verified')->name('dashboard');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Admin only
    Route::middleware('role:admin')->group(function () {
        Route::get('direction/profitability', [DirectionController::class, 'profitabilityComparison'])->name('direction.profitability');

        Route::get('admin/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::get('admin/users/create', [UserController::class, 'create'])->name('admin.users.create');
        Route::post('admin/users', [UserController::class, 'store'])->name('admin.users.store');
        Route::get('admin/users/{user}/edit', [UserController::class, 'edit'])->name('admin.users.edit');
        Route::put('admin/users/{user}', [UserController::class, 'update'])->name('admin.users.update');
        Route::post('admin/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('admin.users.toggle-active');

        Route::get('admin/sla', [SlaConfigController::class, 'index'])->name('admin.sla.index');
        Route::post('admin/sla', [SlaConfigController::class, 'store'])->name('admin.sla.store');
        Route::put('admin/sla/{slaConfig}', [SlaConfigController::class, 'update'])->name('admin.sla.update');
        Route::delete('admin/sla/{slaConfig}', [SlaConfigController::class, 'destroy'])->name('admin.sla.destroy');
        Route::get('direction/synthesis', [DirectionController::class, 'synthesis'])->name('direction.synthesis');
    });

    // Admin + Gestionnaire
    Route::middleware('role:admin,gestionnaire')->group(function () {
        Route::resource('clients', ClientController::class);
        Route::resource('products', ProductController::class);
        Route::resource('purchase-orders', PurchaseOrderController::class);
        Route::post('purchase-orders/{purchase_order}/submit', [PurchaseOrderController::class, 'submit'])->name('purchase-orders.submit');
        Route::post('purchase-orders/{purchase_order}/validate', [PurchaseOrderController::class, 'validate'])->name('purchase-orders.validate');
        Route::post('purchase-orders/{purchase_order}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
        Route::get('purchase-orders/{purchase_order}/pdf', [PurchaseOrderController::class, 'pdf'])->name('purchase-orders.pdf');
        Route::post('purchase-orders/{purchase_order}/send-email', [PurchaseOrderController::class, 'sendEmail'])->name('purchase-orders.send-email');

        Route::resource('invoices', InvoiceController::class)->only(['index', 'create', 'store', 'show', 'destroy']);
        Route::post('invoices/{invoice}/emit', [InvoiceController::class, 'emit'])->name('invoices.emit');
        Route::post('invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel');
        Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
        Route::post('invoices/{invoice}/send-email', [InvoiceController::class, 'sendEmail'])->name('invoices.send-email');

        Route::resource('payments', PaymentController::class)->only(['index', 'create', 'store', 'destroy']);

        Route::get('cost-analysis', [CostAnalysisController::class, 'index'])->name('cost-analysis.index');

        Route::get('reports/profitability', [ReportController::class, 'profitability'])->name('reports.profitability');
        Route::get('reports/profitability/export', [ReportController::class, 'exportProfitability'])->name('reports.profitability.export');
        Route::get('reports/financial', [ReportController::class, 'financial'])->name('reports.financial');
        Route::get('reports/collections', [ReportController::class, 'collections'])->name('reports.collections');
        Route::get('reports/collections/export', [ReportController::class, 'exportCollections'])->name('reports.collections.export');
    });

    // Technicien (+ admin/gestionnaire)
    Route::middleware('role:admin,gestionnaire,technicien')->group(function () {
        Route::resource('warranties', WarrantyController::class)->only(['index', 'show']);

        Route::resource('sav-tickets', SavTicketController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('sav-tickets/{sav_ticket}/assign', [SavTicketController::class, 'assign'])->name('sav-tickets.assign');
        Route::post('sav-tickets/{sav_ticket}/comment', [SavTicketController::class, 'addComment'])->name('sav-tickets.comment');
        Route::post('sav-tickets/{sav_ticket}/update-status', [SavTicketController::class, 'updateStatus'])->name('sav-tickets.update-status');

        Route::get('sav-reports', [SavReportController::class, 'index'])->name('sav-reports.index');
    });
});

require __DIR__.'/auth.php';
