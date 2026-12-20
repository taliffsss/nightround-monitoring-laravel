<?php

return [

    // The service to report to. Change it only if you run your own installation.
    'url' => env('MONITORING_URL', 'https://www.nightround.app'),

    // A team API token that can make changes (Team → API tokens).
    'token' => env('MONITORING_API_TOKEN'),

    // The monitor this application's tasks belong to (its id in the URL of the monitor page).
    'monitor_id' => env('MONITORING_MONITOR_ID'),

    // Minutes a task may run late before you are alerted.
    'grace_minutes' => (int) env('MONITORING_GRACE_MINUTES', 5),

    // Where the synced ping URLs are kept between deploys.
    'cache_path' => storage_path('framework/monitoring-schedule.json'),

];
