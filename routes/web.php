<?php

use Calema\ScheduleEngine\Http\Controllers\CalendarController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    // Calendar View
    Route::get('/schedules/calendar', [CalendarController::class, 'show'])->name('schedules.calendar');
});
