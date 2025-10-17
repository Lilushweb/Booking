<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\Controller as BookingController;

Route::get('/', [BookingController::class, 'index'])->name('home');
Route::get('/api/week', [BookingController::class, 'week']);
Route::get('/api/variants/{variant}/slots', [BookingController::class, 'slots']);
Route::post('/api/variants/{variant}/book', [BookingController::class, 'book']);

Route::get('/dashboard', function () { return Inertia::render('Dashboard'); })
    ->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
