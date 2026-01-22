<?php

use Calema\ScheduleEngine\Http\Controllers\ScheduleTemplateController;
use Calema\ScheduleEngine\Http\Controllers\ScheduleInstanceController;
use Calema\ScheduleEngine\Http\Controllers\CalendarController;
use Illuminate\Support\Facades\Route;

Route::middleware(['api', 'auth:sanctum'])->prefix('api/schedules')->group(function () {
    // Schedule Templates
    Route::prefix('templates')->name('schedules.templates.')->group(function () {
        Route::get('/', [ScheduleTemplateController::class, 'index'])->name('index');
        Route::post('/', [ScheduleTemplateController::class, 'store'])->name('store');
        Route::get('/{template}', [ScheduleTemplateController::class, 'show'])->name('show');
        Route::put('/{template}', [ScheduleTemplateController::class, 'update'])->name('update');
        Route::delete('/{template}', [ScheduleTemplateController::class, 'destroy'])->name('destroy');
        Route::post('/{template}/generate', [ScheduleTemplateController::class, 'generate'])->name('generate');
    });

    // Schedule Instances
    Route::prefix('instances')->name('schedules.instances.')->group(function () {
        Route::get('/', [ScheduleInstanceController::class, 'index'])->name('index');
        Route::post('/', [ScheduleInstanceController::class, 'store'])->name('store');
        Route::get('/{instance}', [ScheduleInstanceController::class, 'show'])->name('show');
        Route::put('/{instance}', [ScheduleInstanceController::class, 'update'])->name('update');
        Route::delete('/{instance}', [ScheduleInstanceController::class, 'destroy'])->name('destroy');
    });

    // Calendar API
    Route::get('/calendar', [CalendarController::class, 'index'])->name('schedules.calendar.api');
});
