<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\StokBarang;
use App\Models\TransaksiStok;
use App\Models\UnitKerjaPemilik;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class StokController extends Controller
{
    public function index(Request $request)
    {
        $barangs = Barang::where('jenis_inventaris', 'Habis Pakai')
            ->withSum('stokTersedia as total_stok', 'qty_sisa')
            ->orderBy('nama_barang')
            ->get();

        $units = UnitKerjaPemilik::where('status', 'Aktif')->orderBy('nama_unit')->get();
        $transactions = TransaksiStok::with(['barang', 'unit', 'details.batch'])
            ->latest('tanggal_transaksi')->latest('id')->take(100)->get();

        $lowStock = $barangs->filter(fn ($b) => (float) $b->stok_minimum > 0 && (float) ($b->total_stok ?? 0) <= (float) $b->stok_minimum);
        $expiring = StokBarang::with('barang')
            ->where('qty_sisa', '>', 0)
            ->whereNotNull('tanggal_expired')
            ->whereDate('tanggal_expired', '<=', now()->addDays(30)->toDateString())
            ->orderBy('tanggal_expired')
            ->get();

        return view('stok.index', compact('barangs', 'units', 'transactions', 'lowStock', 'expiring'));
    }

    public function masuk(Request $request, InventoryService $inventory)
    {
        $data = $request->validate([
            'barang_id' => 'required|exists:barang,id_barang',
            'qty' => 'required|numeric|min:0.01',
            'harga_satuan' => 'nullable|numeric|min:0',
            'kode_batch' => 'nullable|string|max:100',
            'tanggal_transaksi' => 'required|date',
            'tanggal_expired' => 'nullable|date|after_or_equal:tanggal_transaksi',
            'referensi' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $barang = Barang::findOrFail($data['barang_id']);
        if ($barang->jenis_inventaris !== 'Habis Pakai') {
            return back()->withInput()->with('error', 'Transaksi stok FIFO hanya untuk barang Habis Pakai.');
        }

        $inventory->stockIn($data);
        return back()->with('success', 'Stok masuk berhasil dicatat sebagai batch FIFO.');
    }

    public function keluar(Request $request, InventoryService $inventory)
    {
        $data = $request->validate([
            'barang_id' => 'required|exists:barang,id_barang',
            'unit_id' => 'required|exists:unit_kerja_pemilik,unit_id',
            'qty' => 'required|numeric|min:0.01',
            'tanggal_transaksi' => 'required|date',
            'referensi' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string|max:1000',
        ]);

        $barang = Barang::findOrFail($data['barang_id']);
        if ($barang->jenis_inventaris !== 'Habis Pakai') {
            return back()->withInput()->with('error', 'Barang Non Habis Pakai dicatat melalui modul Peminjaman Alat.');
        }

        $inventory->stockOut($data);
        return back()->with('success', 'Stok keluar berhasil. Sistem mengambil batch tertua secara FIFO dan melewati batch expired.');
    }
}
