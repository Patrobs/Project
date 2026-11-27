<?php

namespace App\Http\Controllers;

use App\Models\AnggaranDivisi;
use App\Models\TransaksiStok;
use App\Models\UnitKerjaPemilik;
use Illuminate\Http\Request;

class BudgetController extends Controller
{
    public function index(Request $request)
    {
        $tahun = (int) $request->get('tahun', now()->year);
        $units = UnitKerjaPemilik::where('status', 'Aktif')->orderBy('nama_unit')->get();
        $budgets = AnggaranDivisi::with('unit')->where('tahun', $tahun)->get()->keyBy('unit_id');

        $realisasi = TransaksiStok::selectRaw('unit_id, SUM(nilai_total) as total')
            ->where('tipe', 'KELUAR')
            ->whereNotNull('unit_id')
            ->whereYear('tanggal_transaksi', $tahun)
            ->groupBy('unit_id')
            ->pluck('total', 'unit_id');

        $rows = $units->map(function ($unit) use ($budgets, $realisasi) {
            $budget = $budgets->get($unit->unit_id);
            $anggaran = (float) ($budget?->anggaran ?? 0);
            $used = (float) ($realisasi[$unit->unit_id] ?? 0);
            $percent = $anggaran > 0 ? ($used / $anggaran) * 100 : ($used > 0 ? 100 : 0);

            $status = match (true) {
                $anggaran <= 0 && $used > 0 => 'Belum Ada Anggaran',
                $percent > 100 => 'Melebihi Anggaran',
                $percent >= 90 => 'Kritis',
                $percent >= 70 => 'Perlu Dipantau',
                default => 'Terkendali',
            };

            $rekomendasi = match ($status) {
                'Melebihi Anggaran' => 'Evaluasi pemakaian dan tunda penggunaan non-prioritas.',
                'Kritis' => 'Batasi pengeluaran baru dan tinjau barang yang paling boros.',
                'Perlu Dipantau' => 'Pantau tren pemakaian hingga akhir periode.',
                'Belum Ada Anggaran' => 'Tetapkan anggaran divisi agar biaya dapat dikendalikan.',
                default => 'Pemakaian masih dalam batas anggaran.',
            };

            return compact('unit', 'budget', 'anggaran', 'used', 'percent', 'status', 'rekomendasi');
        });

        $totalAnggaran = $rows->sum('anggaran');
        $totalRealisasi = $rows->sum('used');

        return view('budget.index', compact('tahun', 'rows', 'units', 'totalAnggaran', 'totalRealisasi'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'unit_id' => 'required|exists:unit_kerja_pemilik,unit_id',
            'tahun' => 'required|integer|min:2020|max:2100',
            'anggaran' => 'required|numeric|min:0',
            'catatan' => 'nullable|string|max:1000',
        ]);

        AnggaranDivisi::updateOrCreate(
            ['unit_id' => $data['unit_id'], 'tahun' => $data['tahun']],
            ['anggaran' => $data['anggaran'], 'catatan' => $data['catatan'] ?? null, 'created_by' => auth()->id()]
        );

        return redirect()->route('budget.index', ['tahun' => $data['tahun']])->with('success', 'Anggaran divisi berhasil disimpan.');
    }
}
