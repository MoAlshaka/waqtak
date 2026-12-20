<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BlockController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\ReminderController;
use App\Http\Controllers\Api\ScheduleController;
use App\Http\Controllers\Api\TaskController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/register', [AuthController::class, 'register'])->name('api.register');
    Route::post('auth/login', [AuthController::class, 'login'])->name('api.login');

    Route::middleware(['auth:sanctum', 'active'])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('api.logout');
        Route::get('me', [AuthController::class, 'me'])->name('api.me');
        Route::patch('me', [AuthController::class, 'updateMe'])->name('api.me.update');

        Route::get('today', [ScheduleController::class, 'today'])->name('api.today');
        Route::get('day', [ScheduleController::class, 'day'])->name('api.day');
        Route::get('week', [ScheduleController::class, 'week'])->name('api.week');

        Route::get('categories', [CategoryController::class, 'index'])->name('api.categories.index');
        Route::post('categories', [CategoryController::class, 'store'])->name('api.categories.store');
        Route::patch('categories/{category}', [CategoryController::class, 'update'])->name('api.categories.update');
        Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('api.categories.destroy');

        Route::get('blocks', [BlockController::class, 'index'])->name('api.blocks.index');
        Route::post('blocks', [BlockController::class, 'store'])->name('api.blocks.store');
        Route::get('blocks/{block}', [BlockController::class, 'show'])->name('api.blocks.show');
        Route::patch('blocks/{block}', [BlockController::class, 'update'])->name('api.blocks.update');
        Route::delete('blocks/{block}', [BlockController::class, 'destroy'])->name('api.blocks.destroy');

        Route::get('tasks', [TaskController::class, 'index'])->name('api.tasks.index');
        Route::post('tasks', [TaskController::class, 'store'])->name('api.tasks.store');
        Route::get('tasks/{task}', [TaskController::class, 'show'])->name('api.tasks.show');
        Route::patch('tasks/{task}', [TaskController::class, 'update'])->name('api.tasks.update');
        Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->name('api.tasks.destroy');
        Route::post('tasks/{task}/complete', [TaskController::class, 'complete'])->name('api.tasks.complete');
        Route::post('tasks/{task}/reopen', [TaskController::class, 'reopen'])->name('api.tasks.reopen');

        Route::get('devices', [DeviceController::class, 'index'])->name('api.devices.index');
        Route::post('devices', [DeviceController::class, 'store'])->name('api.devices.store');
        Route::delete('devices/{device}', [DeviceController::class, 'destroy'])->name('api.devices.destroy');

        Route::get('reminders', [ReminderController::class, 'index'])->name('api.reminders.index');
    });
});
