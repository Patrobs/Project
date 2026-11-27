<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\UnitKerjaPemilik;
use App\Models\LembagaKalibrasi;
use App\Models\MonPeralatan;
use App\Models\User;
use App\Models\StokBarang;
use App\Models\PeminjamanAlat;

class DashboardController extends Controller
{
    public function index()
    {
        // Total barang (semua yang ada di tabel barang sekarang)
        $totalAsetKeseluruhan = Barang::count();

        // Total aset aktif (monitoring status 'Terpakai')
        $totalAsetAktif = MonPeralatan::where('status', 'Terpakai')->count();

        // Hitung data
        $totalBarang = Barang::count();
        $totalUnit = UnitKerjaPemilik::count();
        $totalMonitoring = MonPeralatan::count();
        $totalUser = User::count();
        $totalLembagaKalibrasi = LembagaKalibrasi::count();

        // Ringkasan kontrol inventaris tambahan
        $stokMinimum = Barang::where('jenis_inventaris', 'Habis Pakai')
            ->where('stok_minimum', '>', 0)
            ->withSum('stokTersedia as total_stok', 'qty_sisa')
            ->get()
            ->filter(fn ($b) => (float) ($b->total_stok ?? 0) <= (float) $b->stok_minimum)
            ->count();
        $mendekatiExpired = StokBarang::where('qty_sisa', '>', 0)
            ->whereNotNull('tanggal_expired')
            ->whereDate('tanggal_expired', '<=', now()->addDays(30)->toDateString())
            ->count();
        $maintenanceJatuhTempo = MonPeralatan::whereNotNull('tanggal_maintenance_berikutnya')
            ->whereDate('tanggal_maintenance_berikutnya', '<=', now()->addDays(14)->toDateString())
            ->count();
        $alatDipinjam = PeminjamanAlat::where('status', 'Dipinjam')->count();

        // Barang terbaru - ambil 5 saja dengan relasi monitoring
        $barangTerbaru = Barang::with('monitoring')->latest()->take(5)->get();

        return view('dashboard', compact(
            'totalBarang',
            'totalUnit',
            'totalMonitoring',
            'totalUser',
            'totalLembagaKalibrasi',
            'totalAsetAktif',
            'totalAsetKeseluruhan',
            'barangTerbaru',
            'stokMinimum',
            'mendekatiExpired',
            'maintenanceJatuhTempo',
            'alatDipinjam'
        ));
    }
}