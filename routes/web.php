<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\RequirementController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\StaffPortalController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// === AREA ROUTE PERAN 1 (Authentication) ===
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit')->middleware('throttle:5,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::get('/', fn (Request $request) => $request->user()?->role === 'staff'
    ? redirect()->route('staff-portal.index')
    : redirect()->route('dashboard'));

// === AREA ROUTE ADMIN ===
Route::middleware(['auth', 'role:admin'])->group(function () {

    // === AREA ROUTE PERAN 1 (Dashboard & Master Data) ===
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::resource('staff', StaffController::class)->except(['show', 'destroy']);
    Route::patch('/staff/{staff}/toggle', [StaffController::class, 'toggle'])->name('staff.toggle');
    Route::resource('locations', LocationController::class)->except(['show', 'destroy']);
    Route::resource('shifts', ShiftController::class)->except(['show', 'destroy']);

    // === AREA ROUTE PERAN 2 (Requirements & Availability) ===
    Route::get('/requirements', [RequirementController::class, 'index'])->name('requirements.index');
    Route::put('/requirements', [RequirementController::class, 'update'])->name('requirements.update');
    Route::get('/availability', [AvailabilityController::class, 'index'])->name('availability.index');
    Route::put('/availability', [AvailabilityController::class, 'update'])->name('availability.update');

    // === AREA ROUTE PERAN 3 (Schedules) ===
    Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules.index');
    Route::post('/schedules/batches', [ScheduleController::class, 'storeBatch'])->name('schedules.batches.store');
    Route::delete('/schedules/batches/{batch}', [ScheduleController::class, 'destroyBatch'])->name('schedules.batches.destroy');
    Route::post('/schedules/batches/{batch}/regenerate', [ScheduleController::class, 'regenerate'])->name('schedules.batches.regenerate');
    Route::post('/schedules/batches/{batch}/publish', [ScheduleController::class, 'publish'])->name('schedules.batches.publish');
    Route::post('/schedules/batches/{batch}/assign', [ScheduleController::class, 'assignStaff'])->name('schedules.batches.assign');
    Route::put('/schedules/assignments/{assignment}', [ScheduleController::class, 'updateAssignment'])->name('schedules.assignments.update');
    Route::get('/schedules/print', [ScheduleController::class, 'print'])->name('schedules.print');

    // === AREA ROUTE PERAN 4 (Reports) ===
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/pdf', [ReportController::class, 'pdf'])->name('reports.pdf');
    Route::get('/reports/print', [ReportController::class, 'print'])->name('reports.print');

});

// === AREA ROUTE PERAN 4 (Staff Portal) ===
Route::middleware(['auth', 'role:staff'])->group(function () {
    Route::get('/staff-portal', [StaffPortalController::class, 'index'])->name('staff-portal.index');
});
