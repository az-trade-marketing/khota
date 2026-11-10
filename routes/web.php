<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:30,1');
});
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/manifest.webmanifest', App\Http\Controllers\ManifestController::class)->name('manifest');
Route::get('/kid', fn () => view('auth.login'))->name('kid.login'); // replaced in A4 (child PIN login)
Route::get('/dar-logo', fn () => abort(404))->name('dar.logo');      // replaced in A3

Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('/password/change', [PasswordController::class, 'show'])->name('password.change');
    Route::post('/password/change', [PasswordController::class, 'save'])->name('password.change.save');

    // Shells (A2) — temporary landing targets
    Route::get('/admin', fn () => 'admin')->name('admin.dashboard');
    Route::get('/app', fn () => 'app')->name('app.map');
    Route::get('/parent', fn () => 'parent')->name('parent.home');
});
