<?php

return [
    'expiry_reminder_days' => env('INVENTORY_EXPIRY_REMINDER_DAYS', 30),
    'maintenance_reminder_days' => env('INVENTORY_MAINTENANCE_REMINDER_DAYS', 14),
    'procurement_email' => env('PROCUREMENT_EMAIL'),
    'procurement_whatsapp' => env('PROCUREMENT_WHATSAPP'),
    'whatsapp_webhook' => env('PROCUREMENT_WHATSAPP_WEBHOOK'),
];
