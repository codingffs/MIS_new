<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('mis:check-alerts')->dailyAt('08:00');
