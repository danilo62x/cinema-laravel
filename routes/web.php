<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

// ─── Site público ────────────────────────────────────────────
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/filmes', [SiteController::class, 'movies'])->name('movies');
Route::get('/filme/{slug}', [SiteController::class, 'movie'])->name('movie');
Route::get('/sessao/{id}', [SiteController::class, 'session'])->name('session');
Route::get('/meus-ingressos', [SiteController::class, 'myTickets'])->name('my-tickets');
Route::get('/precos', [SiteController::class, 'prices'])->name('prices');

// ─── Autenticação (só visitante, layout em branco) ───────────
Route::middleware('guest.mock')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register'])->name('register.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ─── Área do gerente (sidebar + topbar, auth-gated mock) ─────
Route::middleware('auth.mock')->group(function () {
    Route::get('/app', [AppController::class, 'dashboard'])->name('dashboard');
    Route::get('/app/filmes', [AppController::class, 'movies'])->name('app.movies');
    Route::get('/app/sessoes', [AppController::class, 'sessions'])->name('app.sessions');
    Route::get('/app/sessoes/{id}', [AppController::class, 'sessionEditor'])->name('app.session-editor');
    Route::get('/app/salas', [AppController::class, 'rooms'])->name('app.rooms');
    Route::get('/app/vendas', [AppController::class, 'sales'])->name('app.sales');
    Route::get('/app/configuracoes', [AppController::class, 'settings'])->name('app.settings');
});

// ─── Fallback 404 ────────────────────────────────────────────
Route::fallback(fn () => response()->view('pages.not-found', ['pageTitle' => '404'], 404));
