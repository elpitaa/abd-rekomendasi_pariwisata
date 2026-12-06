<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DestinationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// --- Autentikasi ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// --- Halaman User (harus login, role: user) ---
Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/', [DestinationController::class, 'index'])->name('destinations.index');
});

// --- Halaman Admin (harus login, role: admin) ---
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/',                                  [AdminController::class, 'dashboard'])->name('dashboard');

    // Kelola Wisata
    Route::get('/wisata',                            [AdminController::class, 'wisataIndex'])->name('wisata.index');
    Route::get('/wisata/tambah',                     [AdminController::class, 'wisataCreate'])->name('wisata.create');
    Route::post('/wisata',                           [AdminController::class, 'wisataStore'])->name('wisata.store');
    Route::get('/wisata/{destination}/edit',         [AdminController::class, 'wisataEdit'])->name('wisata.edit');
    Route::put('/wisata/{destination}',              [AdminController::class, 'wisataUpdate'])->name('wisata.update');
    Route::delete('/wisata/{destination}',           [AdminController::class, 'wisataDestroy'])->name('wisata.destroy');

    // Kelola Akun
    Route::get('/akun',                              [AdminController::class, 'akunIndex'])->name('akun.index');
    Route::get('/akun/tambah',                       [AdminController::class, 'akunCreate'])->name('akun.create');
    Route::post('/akun',                             [AdminController::class, 'akunStore'])->name('akun.store');
    Route::get('/akun/{user}/edit',                  [AdminController::class, 'akunEdit'])->name('akun.edit');
    Route::put('/akun/{user}',                       [AdminController::class, 'akunUpdate'])->name('akun.update');
    Route::delete('/akun/{user}',                    [AdminController::class, 'akunDestroy'])->name('akun.destroy');
});
