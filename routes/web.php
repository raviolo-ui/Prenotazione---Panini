<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Bar;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = auth()->user();

    return redirect()->route(match (true) {
        ! $user => 'login',
        $user->isBar() => 'bar.dashboard',
        default => 'menu',
    });
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/accedi', [AuthController::class, 'show'])->name('login');
    Route::get('/accedi/account-non-valido', [AuthController::class, 'wrongAccount'])->name('login.wrong');
    Route::get('/auth/google', [AuthController::class, 'redirect'])->name('auth.google');
    Route::get('/auth/google/callback', [AuthController::class, 'callback'])->name('auth.google.callback');
    Route::post('/accedi/prova', [AuthController::class, 'devLogin'])->name('login.dev');
});

Route::middleware('auth')->group(function () {
    Route::post('/esci', [AuthController::class, 'logout'])->name('logout');

    Route::middleware('student')->group(function () {
        Route::get('/panini', [MenuController::class, 'index'])->name('menu');
        Route::get('/i-miei-ordini', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/i-miei-ordini/{order}/modifica', [MenuController::class, 'edit'])->name('orders.edit');
        Route::post('/ordini', [OrderController::class, 'store'])->name('orders.store');
        Route::put('/ordini/{order}', [OrderController::class, 'update'])->name('orders.update');
        Route::delete('/ordini/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
    });

    Route::middleware('bar')->prefix('bar')->name('bar.')->group(function () {
        Route::get('/', [Bar\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dati', [Bar\DashboardController::class, 'data'])->name('data');
        Route::post('/scaldare/{product}', [Bar\DashboardController::class, 'togglePrep'])->name('prep');
        Route::post('/ordini/{order}/consegna', [Bar\DashboardController::class, 'toggleDelivered'])->name('deliver');

        Route::get('/listino', [Bar\ProductController::class, 'index'])->name('products');
        Route::post('/listino', [Bar\ProductController::class, 'store'])->name('products.store');
        Route::put('/listino/{product}', [Bar\ProductController::class, 'update'])->name('products.update');
        Route::post('/listino/{product}/disponibile', [Bar\ProductController::class, 'toggle'])->name('products.toggle');

        Route::get('/storico', [Bar\HistoryController::class, 'index'])->name('history');

        Route::get('/avvisi', [Bar\AnnouncementController::class, 'index'])->name('announcements');
        Route::post('/avvisi', [Bar\AnnouncementController::class, 'store'])->name('announcements.store');
        Route::put('/avvisi/{announcement}', [Bar\AnnouncementController::class, 'update'])->name('announcements.update');
        Route::post('/avvisi/{announcement}/visibile', [Bar\AnnouncementController::class, 'toggle'])->name('announcements.toggle');
        Route::delete('/avvisi/{announcement}', [Bar\AnnouncementController::class, 'destroy'])->name('announcements.destroy');
    });
});
