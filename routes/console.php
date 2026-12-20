<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('subscriptions:renew')->dailyAt('01:00')->withoutOverlapping();
// The IP-to-country database behind product prices and the country saved at sign-up.
Schedule::command('hub:geoip-update')->monthlyOn(3, '02:30')->withoutOverlapping();
