<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\RequirementController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit')->middleware('throttle:5,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');
Route::get('/', fn() => auth()->check() && auth()->user()->role === 'staff'
    ? redirect()->route('staff-portal.index') : redirect()->route('dashboard'));

Route::middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::resource('staff', StaffController::class)->except(['show', 'destroy']);
    Route::patch('/staff/{staff}/toggle', [StaffController::class, 'toggle'])->name('staff.toggle');
    Route::resource('locations', LocationController::class)->except(['show', 'destroy']);
    Route::resource('shifts', ShiftController::class)->except(['show', 'destroy']);

    // AREA ROUTE PERAN 2 (Requirements & Availability)
    Route::get('/requirements', [RequirementController::class, 'index'])->name('requirements.index');
    Route::put('/requirements', [RequirementController::class, 'update'])->name('requirements.update');
    Route::get('/availability', [AvailabilityController::class, 'index'])->name('availability.index');
    Route::put('/availability', [AvailabilityController::class, 'update'])->name('availability.update');

});