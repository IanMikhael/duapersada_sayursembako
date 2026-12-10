<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    $source = database_path('database.sqlite');
    if (File::exists($source)) {
        $backupDir = storage_path('app/backups');
        File::ensureDirectoryExists($backupDir);
        File::copy($source, $backupDir . '/dua-persada-' . now()->format('Y-m-d') . '.sqlite');
    }
})->dailyAt('23:55');
