<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\BillingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth'])->group(function () {
    // Executive Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // CRM Lead Pipeline & Kanban
    Route::get('/pipeline', [LeadController::class, 'index'])->name('crm.pipeline');
    Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
    Route::put('/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
    Route::patch('/leads/{lead}/stage', [LeadController::class, 'updateStage'])->name('leads.update-stage');
    Route::delete('/leads/{lead}', [LeadController::class, 'destroy'])->name('leads.destroy');

    // Audit Trail Explorer (Admins & Owners)
    Route::get('/audit-logs', [AuditLogController::class, 'index'])
        ->middleware('role:owner,admin')
        ->name('audit-logs.index');

    // Team & RBAC Management (Admins & Owners)
    Route::get('/team', [TeamController::class, 'index'])
        ->middleware('role:owner,admin')
        ->name('team.index');
    Route::post('/team', [TeamController::class, 'store'])
        ->middleware('role:owner,admin')
        ->name('team.store');
    Route::patch('/team/{user}/role', [TeamController::class, 'updateRole'])
        ->middleware('role:owner,admin')
        ->name('team.update-role');
    Route::delete('/team/{user}', [TeamController::class, 'destroy'])
        ->middleware('role:owner,admin')
        ->name('team.destroy');

    // Subscription & Billing Hub
    Route::get('/billing', [BillingController::class, 'index'])->name('billing.index');
    Route::post('/billing/switch-plan', [BillingController::class, 'switchPlan'])
        ->middleware('role:owner')
        ->name('billing.switch-plan');

    // User Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
