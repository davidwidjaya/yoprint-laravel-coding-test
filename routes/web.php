<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'dashboard'])->name('dashboard');
Route::post('/uploads', [DashboardController::class, 'uploads'])->name('uploads');
Route::get('/uploads/list', [DashboardController::class, 'uploadList'])->name('uploads.list');