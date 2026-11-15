<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

// Track G (M9) scheduler entries (15.5, timezone Asia/Karachi). Required from routes/console.php.

Schedule::command('quotations:expire')->dailyAt('00:15')->withoutOverlapping();
