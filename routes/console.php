<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Daily housekeeping: flag verified documents that have passed their expiry.
Schedule::command('documents:flag-expired')->dailyAt('02:00');

// Daily performance snapshot for dashboard trends.
Schedule::command('snapshots:capture')->dailyAt('02:15');

// Daily alert digest for documents nearing expiry.
Schedule::command('notifications:expiring-documents')->dailyAt('07:00');
