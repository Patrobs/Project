<?php

namespace App\Http\Controllers;

use App\Models\InventoryNotification;
use App\Services\InventoryAlertService;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = InventoryNotification::with('barang')->latest()->paginate(30);
        return view('notifications.index', compact('notifications'));
    }

    public function refresh(InventoryAlertService $alerts)
    {
        $result = $alerts->checkAll();
        return back()->with('success', 'Pemeriksaan notifikasi selesai. Temuan baru: ' . array_sum($result) . '.');
    }

    public function read(InventoryNotification $notification)
    {
        $notification->update(['status' => 'Dibaca']);
        return back();
    }

    public function readAll()
    {
        InventoryNotification::where('status', 'Belum Dibaca')->update(['status' => 'Dibaca']);
        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
