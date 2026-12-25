<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Schedule::command('tapbpa:issue-annual-invoices')->yearlyOn(7, 1, '00:15');
\Illuminate\Support\Facades\Schedule::command('tapbpa:issue-promoter-fund')->yearlyOn(7, 1, '00:20');
