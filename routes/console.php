<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Mantiene la tabla de auditoría dentro del período de retención (config/kairos.php).
Schedule::command('auditoria:depurar --force')->monthly();
