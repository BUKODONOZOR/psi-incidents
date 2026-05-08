<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment('Psicol — Sistema de Gestión de Incidentes');
})->purpose('Display an inspiring quote');
