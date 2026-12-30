<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItineraryController;
use App\Http\Controllers\SavingsController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\ShareController;
use App\Http\Controllers\SuggestionController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TripController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/entrar', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/cadastro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/cadastro', [AuthController::class, 'register'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::post('/sair', [AuthController::class, 'logout'])->name('logout');

    Route::post('/viagens', [TripController::class, 'store'])->name('trips.store');
    Route::put('/viagens/{trip}', [TripController::class, 'update'])->name('trips.update');
    Route::delete('/viagens/{trip}', [TripController::class, 'destroy'])->name('trips.destroy');
    Route::post('/viagens/{trip}/abrir', [TripController::class, 'open'])->name('trips.open');

    // Quadro (Kanban)
    Route::get('/quadro', [BoardController::class, 'index'])->name('quadro');
    Route::post('/viagens/{trip}/itens', [BoardController::class, 'store'])->name('items.store');
    Route::patch('/viagens/{trip}/quadro', [BoardController::class, 'reorder'])->name('items.reorder');
    Route::put('/itens/{item}', [BoardController::class, 'update'])->name('items.update');
    Route::delete('/itens/{item}', [BoardController::class, 'destroy'])->name('items.destroy');

    // Roteiro (calendário)
    Route::get('/roteiro', [ItineraryController::class, 'index'])->name('roteiro');
    Route::get('/roteiro/pdf', [ItineraryController::class, 'pdf'])->name('roteiro.pdf');
    Route::patch('/itens/{item}/agenda', [ItineraryController::class, 'schedule'])->name('items.schedule');

    // Cofrinho
    Route::get('/cofrinho', [SavingsController::class, 'index'])->name('cofrinho');
    Route::post('/viagens/{trip}/depositos', [SavingsController::class, 'store'])->name('deposits.store');
    Route::delete('/depositos/{deposit}', [SavingsController::class, 'destroy'])->name('deposits.destroy');

    // Buscar e reservar
    Route::get('/buscar', [SearchController::class, 'index'])->name('buscar');

    // Compartilhar: convites (só o dono) e entrada por link/código (limite contra chute de códigos)
    Route::post('/viagens/{trip}/convites', [ShareController::class, 'store'])->name('invites.store');
    Route::delete('/convites/{invite}', [ShareController::class, 'revoke'])->name('invites.revoke');
    Route::delete('/viagens/{trip}/participantes/{user}', [ShareController::class, 'removeMember'])->name('members.remove');
    Route::middleware('throttle:20,1')->group(function () {
        Route::post('/convite', [ShareController::class, 'find'])->name('invite.find');
        Route::get('/convite/{token}', [ShareController::class, 'show'])->name('invite.show');
        Route::post('/convite/{token}', [ShareController::class, 'accept'])->name('invite.accept');
    });

    // Chat do World: 20 pesquisas por hora por usuário (as fontes são grátis, mas com limite diário)
    Route::post('/viagens/{trip}/sugestoes', [SuggestionController::class, 'store'])->middleware('throttle:20,60')->name('trips.suggest');
    Route::post('/viagens/{trip}/sugestoes/salvar', [SuggestionController::class, 'save'])->name('trips.suggest.save');

    // Tarefas até o embarque
    Route::get('/tarefas', [TaskController::class, 'index'])->name('tarefas');
    Route::patch('/viagens/{trip}/tarefas', [TaskController::class, 'toggle'])->name('tasks.toggle');
});
