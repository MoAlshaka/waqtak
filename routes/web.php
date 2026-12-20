<?php

use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\SettingsController;
use App\Http\Controllers\Web\TaskBoardController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->name('register.attempt');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('today', [DashboardController::class, 'today'])->name('dashboard');
    Route::get('week', [DashboardController::class, 'week'])->name('week');
    Route::post('blocks', [DashboardController::class, 'storeBlock'])->name('blocks.store');
    Route::patch('blocks/{block}', [DashboardController::class, 'updateBlock'])->name('blocks.update');
    Route::delete('blocks/{block}', [DashboardController::class, 'destroyBlock'])->name('blocks.destroy');

    Route::get('tasks', [TaskBoardController::class, 'index'])->name('tasks.index');
    Route::post('tasks', [TaskBoardController::class, 'store'])->name('tasks.store');
    Route::patch('tasks/{task}', [TaskBoardController::class, 'update'])->name('tasks.update');
    Route::post('tasks/{task}/complete', [TaskBoardController::class, 'complete'])->name('tasks.complete');
    Route::post('tasks/{task}/reopen', [TaskBoardController::class, 'reopen'])->name('tasks.reopen');
    Route::delete('tasks/{task}', [TaskBoardController::class, 'destroy'])->name('tasks.destroy');

    Route::get('settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::patch('settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::patch('settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
    Route::post('locale', [SettingsController::class, 'switchLocale'])->name('locale.switch');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('users', [AdminUserController::class, 'store'])->name('users.store');
        Route::get('users/{user}', [AdminUserController::class, 'show'])->name('users.show');
        Route::patch('users/{user}/status', [AdminUserController::class, 'updateStatus'])->name('users.status');
        Route::patch('users/{user}/plan', [AdminUserController::class, 'updatePlan'])->name('users.plan');
    });
});
