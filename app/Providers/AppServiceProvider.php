<?php

namespace App\Providers;

use App\Models\InventoryNotification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('layouts.app', function ($view) {
            $count = 0;
            try {
                if (Schema::hasTable('inventory_notifications')) {
                    $count = InventoryNotification::where('status', 'Belum Dibaca')->count();
                }
            } catch (\Throwable $e) {
                $count = 0;
            }
            $view->with('inventoryUnread', $count);
        });
    }
}
