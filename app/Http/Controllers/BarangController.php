<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\UnitKerjaPemilik;
use App\Models\LembagaKalibrasi;
use App\Models\MonPeralatan;
use Illuminate\Http\Request;

class BarangController extends Controller
{
    public function index(Request $request)
    {
        $allBarangs = Barang::with('monitoring')
            ->withSum('stokTersedia as total_stok', 'qty_sisa')
            ->orderBy('created_at', 'desc')
            ->get();

        $barangs = $allBarangs;
        if ($request->get('stok') === 'minimum') {
            $barangs = $allBarangs->filter(function ($barang) {
                return $barang->jenis_inventaris === 'Habis Pakai'
                    && (float) $barang->stok_minimum > 0
                    && (float) ($barang->total_stok ?? 0) <= (float) $barang->stok_minimum;
            })->values();
        }

        if ($request->filled('jenis_inventaris')) {
            $barangs = $barangs->where('jenis_inventaris', $request->jenis_inventaris)->values();
        }

        $totalBarang = $allBarangs->count();
        $barangSudahMonitoring = $allBarangs->filter(fn ($barang) => $barang->monitoring && $barang->monitoring->count() > 0)->count();
        $barangBelumMonitoring = $totalBarang - $barangSudahMonitoring;
        $barangRusak = MonPeralatan::whereIn('kondisi', ['Rusak Ringan', 'Rusak Berat'])->distinct('barang_id')->count('barang_id');
        $stokMinimum = $allBarangs->filter(fn ($b) => $b->jenis_inventaris === 'Habis Pakai' && (float) $b->stok_minimum > 0 && (float) ($b->total_stok ?? 0) <= (float) $b->stok_minimum)->count();

        $units = UnitKerjaPemilik::all();
        $lembagas = LembagaKalibrasi::all();

        return view('barang.index', compact(
            'barangs', 'totalBarang', 'barangSudahMonitoring', 'barangBelumMonitoring',
            'barangRusak', 'stokMinimum', 'units', 'lembagas'
        ));
    }

    public function store(Request $request)
    {
        $data = $this->validateBarang($request);
        Barang::create($data);
        return redirect()->route('barang.index')->with('success', '✅ Barang berhasil ditambahkan!');
    }

    public function update(Request $request, Barang $barang)
    {
        $data = $this->validateBarang($request);
        $barang->update($data);
        return redirect()->route('barang.index')->with('success', '✅ Barang berhasil diperbarui!');
    }

    public function destroy(Barang $barang)
    {
        if ($barang->transaksiStok()->exists() || $barang->peminjaman()->exists()) {
            return redirect()->route('barang.index')->with('error', 'Barang tidak dapat dihapus karena sudah memiliki riwayat transaksi stok/peminjaman. Nonaktifkan atau pertahankan datanya untuk kebutuhan audit.');
        }

        $barang->delete();
        return redirect()->route('barang.index')->with('success', '✅ Barang berhasil dihapus!');
    }

    public function label(Barang $barang)
    {
        $barang->setAttribute('total_stok', $barang->stokTersedia()->sum('qty_sisa'));
        return view('barang.label', compact('barang'));
    }

    private function validateBarang(Request $request): array
    {
        $data = $request->validate([
            'nama_barang' => 'required|string|max:255',
            'tag_number' => 'nullable|string|max:100',
            'merk_tipe' => 'nullable|string|max:255',
            'serial_number' => 'nullable|string|max:255',
            'warna' => 'nullable|string|max:100',
            'ukuran' => 'nullable|string|max:100',
            'jenis_inventaris' => 'required|in:Habis Pakai,Non Habis Pakai',
            'kategori_barang' => 'nullable|string|max:100',
            'satuan' => 'nullable|string|max:50',
            'stok_minimum' => 'nullable|numeric|min:0',
            'lokasi' => 'nullable|string|max:255',
            'tanggal_perolehan' => 'nullable|date',
            'harga_perolehan' => 'nullable|numeric|min:0',
            'dapat_dipinjam' => 'nullable|boolean',
            'keterangan' => 'nullable|string|max:2000',
        ]);

        $data['dapat_dipinjam'] = $data['jenis_inventaris'] === 'Non Habis Pakai' && $request->boolean('dapat_dipinjam');
        return $data;
    }
}
