<?php

namespace App\Http\Controllers;

use App\Models\MonPeralatan;
use App\Services\InventoryAlertService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MaintenanceController extends Controller
{
    public function index(Request $request)
    {
        $filter = $request->get('filter');
        $query = MonPeralatan::with(['barang', 'unit'])->orderByRaw('tanggal_maintenance_berikutnya IS NULL')->orderBy('tanggal_maintenance_berikutnya');

        if ($filter === 'jatuh_tempo') {
            $query->whereNotNull('tanggal_maintenance_berikutnya')->whereDate('tanggal_maintenance_berikutnya', '<=', now()->addDays(14));
        }

        $monitorings = $query->get();
        $dueSoon = MonPeralatan::whereNotNull('tanggal_maintenance_berikutnya')->whereDate('tanggal_maintenance_berikutnya', '<=', now()->addDays(14))->count();
        $overdue = MonPeralatan::whereNotNull('tanggal_maintenance_berikutnya')->whereDate('tanggal_maintenance_berikutnya', '<', today())->count();

        return view('maintenance.index', compact('monitorings', 'dueSoon', 'overdue', 'filter'));
    }

    public function update(Request $request, MonPeralatan $monitoring, InventoryAlertService $alerts)
    {
        $data = $request->validate([
            'tanggal_maintenance_terakhir' => 'nullable|date',
            'interval_maintenance_hari' => 'nullable|integer|min:1|max:3650',
            'tanggal_maintenance_berikutnya' => 'nullable|date',
            'catatan_maintenance' => 'nullable|string|max:2000',
        ]);

        if (empty($data['tanggal_maintenance_berikutnya']) && !empty($data['tanggal_maintenance_terakhir']) && !empty($data['interval_maintenance_hari'])) {
            $data['tanggal_maintenance_berikutnya'] = Carbon::parse($data['tanggal_maintenance_terakhir'])->addDays((int) $data['interval_maintenance_hari'])->toDateString();
        }

        $monitoring->update($data);
        $alerts->checkMaintenance();

        return back()->with('success', 'Jadwal maintenance berhasil diperbarui.');
    }
}
