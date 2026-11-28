<?php

use App\Http\Controllers\Crm\LeadController;
use App\Http\Controllers\Crm\TaskController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Finance\FinanceController;
use App\Http\Controllers\Portal\ReviewController;
use App\Http\Controllers\Project\ProjectController;
use App\Http\Controllers\Project\ProjectTrackingController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PublicController::class, 'index'])->name('home');
Route::post('/track-project', [PublicController::class, 'trackProject'])->name('public.track');
Route::post('/inquiries', [PublicController::class, 'storeInquiry'])->name('public.inquiries.store');

Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard adaptif (Owner, Crew, Customer)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Modul 1: CRM (Khusus Owner)
    Route::middleware('role:owner')->prefix('crm')->name('crm.')->group(function () {
        Route::get('/leads', [LeadController::class, 'index'])->name('leads.index');
        Route::post('/leads', [LeadController::class, 'store'])->name('leads.store');
        Route::put('/leads/{lead}', [LeadController::class, 'update'])->name('leads.update');
        Route::post('/leads/{lead}/histories', [LeadController::class, 'storeHistory'])->name('leads.histories.store');
        Route::post('/leads/{lead}/convert', [LeadController::class, 'convertToCustomer'])->name('leads.convert');
    });

    // Modul 2: To-Do List & Follow Up (Owner & Crew)
    Route::middleware('role:owner,crew')->prefix('tasks')->name('tasks.')->group(function () {
        Route::get('/', [TaskController::class, 'index'])->name('index');
        Route::post('/', [TaskController::class, 'store'])->name('store');
        Route::patch('/{task}/status', [TaskController::class, 'updateStatus'])->name('status');
    });

    // Modul 3 & 4: Project Management & Progress Tracking
    Route::prefix('projects')->name('projects.')->group(function () {
        Route::get('/', [ProjectController::class, 'index'])->name('index');
        Route::post('/', [ProjectController::class, 'store'])->middleware('role:owner')->name('store');
        Route::post('/{project}/crews', [ProjectController::class, 'assignCrew'])->middleware('role:owner')->name('crews.store');

        // Progress & Google Drive (Owner & Crew)
        Route::patch('/{project}/progress', [ProjectTrackingController::class, 'updateProgress'])
            ->middleware('role:owner,crew')->name('progress');
        Route::patch('/revisions/{revision}/resolve', [ProjectTrackingController::class, 'resolveRevision'])
            ->middleware('role:owner,crew')->name('revisions.resolve');

        // Revisi & Review dari Pelanggan (Customer)
        Route::post('/{project}/revisions', [ProjectTrackingController::class, 'storeRevision'])
            ->middleware('role:customer')->name('revisions.store');
        Route::post('/{project}/review', [ReviewController::class, 'store'])
            ->middleware('role:customer')->name('review.store');
    });

    // Modul 5: Financial Management (Khusus Owner — Crew dilarang akses profit bisnis)
    Route::middleware('role:owner')->prefix('finance')->name('finance.')->group(function () {
        Route::get('/', [FinanceController::class, 'index'])->name('index');
        Route::post('/payments', [FinanceController::class, 'storePayment'])->name('payments.store');
        Route::post('/expenses', [FinanceController::class, 'storeExpense'])->name('expenses.store');
        Route::patch('/crew-payouts/{projectCrew}/paid', [FinanceController::class, 'markCrewPaid'])->name('crew.paid');
    });

    // Modul 6: Moderasi Review & Rating (Khusus Owner)
    Route::middleware('role:owner')->prefix('reviews')->name('reviews.')->group(function () {
        Route::get('/', [ReviewController::class, 'index'])->name('index');
        Route::patch('/{review}/publish', [ReviewController::class, 'togglePublish'])->name('publish');
    });
});
