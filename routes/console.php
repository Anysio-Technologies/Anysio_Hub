<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('subscriptions:renew')->dailyAt('01:00')->withoutOverlapping();
