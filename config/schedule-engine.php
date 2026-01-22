<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Schedule Engine Configuration
    |--------------------------------------------------------------------------
    |
    | Configuration options for the schedule engine module
    |
    */

    // Default duration for schedules (in minutes)
    'default_duration' => 60,

    // Maximum instances to generate at once
    'max_generation_limit' => 365,

    // Default recurrence patterns
    'recurrence_patterns' => [
        'daily' => '毎日',
        'weekly' => '毎週',
        'biweekly' => '隔週',
        'monthly' => '毎月',
    ],

    // Schedule statuses
    'statuses' => [
        'scheduled' => '予定',
        'cancelled' => 'キャンセル',
        'completed' => '完了',
        'in_progress' => '進行中',
    ],

    // Calendar display options
    'calendar' => [
        'default_view' => 'dayGridMonth',
        'time_format' => 'H:i',
        'date_format' => 'Y-m-d',
    ],

    // Enable/disable features
    'features' => [
        'allow_participant_tracking' => true,
        'allow_instructor_assignment' => true,
        'allow_location_management' => true,
        'allow_exception_dates' => true,
    ],
];
