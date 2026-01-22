<?php

use Calema\ScheduleEngine\Http\Controllers\CalendarController;
use Calema\ScheduleEngine\Http\Controllers\ScheduleTemplateController;
use Calema\ScheduleEngine\Http\Controllers\ScheduleInstanceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->prefix('schedules')->name('schedules.')->group(function () {
    // Calendar View
    Route::get('/calendar', [CalendarController::class, 'show'])->name('calendar');

    // Template Web Routes
    Route::get('/templates/create', [ScheduleTemplateController::class, 'create'])->name('templates.create');
    Route::post('/templates', [ScheduleTemplateController::class, 'storeWeb'])->name('templates.store.web');

    // Instance Web Routes
    Route::get('/instances/create', [ScheduleInstanceController::class, 'create'])->name('instances.create');
    Route::post('/instances', [ScheduleInstanceController::class, 'store'])->name('instances.store.web');
});
