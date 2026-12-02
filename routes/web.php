<?php

use App\Http\Controllers\OfficerReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

// Public Routes (Warga & Pemantau)
Route::get('/', [ReportController::class, 'index'])->name('home');
Route::get('/lapor', [ReportController::class, 'create'])->name('reports.create');
Route::post('/lapor', [ReportController::class, 'store'])->name('reports.store');
Route::get('/laporan/cari', [ReportController::class, 'search'])->name('reports.search');
Route::get('/laporan/{report_no}', [ReportController::class, 'show'])->name('reports.show');

// Authenticated Officer / Admin Routes
Route::middleware(['auth', 'officer'])->group(function () {
    Route::get('/dashboard', [OfficerReportController::class, 'index'])->name('dashboard');
    Route::get('/petugas/laporan/{report}', [OfficerReportController::class, 'show'])->name('officer.reports.show');
    Route::patch('/petugas/laporan/{report}/status', [OfficerReportController::class, 'updateStatus'])->name('officer.reports.status');
    Route::post('/petugas/laporan/{report}/duplicate', [OfficerReportController::class, 'markDuplicate'])->name('officer.reports.duplicate');
    Route::delete('/petugas/laporan/{report}', [OfficerReportController::class, 'destroy'])->name('officer.reports.destroy');
});

// General Authenticated User Profile Routes
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
