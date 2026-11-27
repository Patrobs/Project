<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\InventoryAlertService;

Artisan::command('inventory:check-alerts', function (InventoryAlertService $alerts) {
    $result = $alerts->checkAll();
    $this->info('Pemeriksaan inventaris selesai. Notifikasi baru: ' . array_sum($result));
})->purpose('Periksa stok minimum, expired, dan jadwal maintenance');

Schedule::command('inventory:check-alerts')->dailyAt('08:00')->withoutOverlapping();
