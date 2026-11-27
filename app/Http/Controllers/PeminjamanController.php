<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\PeminjamanAlat;
use App\Models\UnitKerjaPemilik;
use Illuminate\Http\Request;

class PeminjamanController extends Controller
{
    public function index()
    {
        $barangs = Barang::where('jenis_inventaris', 'Non Habis Pakai')
            ->where('dapat_dipinjam', true)
            ->orderBy('nama_barang')->get();
        $units = UnitKerjaPemilik::where('status', 'Aktif')->orderBy('nama_unit')->get();
        $loans = PeminjamanAlat::with(['barang', 'unit', 'creator'])->latest('tanggal_pinjam')->latest('id')->get();
        $aktif = $loans->where('status', 'Dipinjam')->count();
        $terlambat = $loans->filter(fn ($loan) => $loan->status === 'Dipinjam' && $loan->rencana_kembali && $loan->rencana_kembali->isPast())->count();

        return view('peminjaman.index', compact('barangs', 'units', 'loans', 'aktif', 'terlambat'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'barang_id' => 'required|exists:barang,id_barang',
            'nama_peminjam' => 'required|string|max:255',
            'unit_id' => 'nullable|exists:unit_kerja_pemilik,unit_id',
            'tanggal_pinjam' => 'required|date',
            'rencana_kembali' => 'nullable|date|after_or_equal:tanggal_pinjam',
            'kondisi_keluar' => 'nullable|string|max:255',
            'catatan' => 'nullable|string|max:1000',
        ]);

        $barang = Barang::findOrFail($data['barang_id']);
        if ($barang->jenis_inventaris !== 'Non Habis Pakai' || !$barang->dapat_dipinjam) {
            return back()->withInput()->with('error', 'Barang ini tidak ditandai sebagai alat yang dapat dipinjam.');
        }

        if (PeminjamanAlat::where('barang_id', $barang->id_barang)->where('status', 'Dipinjam')->exists()) {
            return back()->withInput()->with('error', 'Alat tersebut masih dipinjam dan belum dikembalikan.');
        }

        PeminjamanAlat::create($data + ['jumlah' => 1, 'status' => 'Dipinjam', 'created_by' => auth()->id()]);
        return back()->with('success', 'Peminjaman alat berhasil dicatat.');
    }

    public function kembali(Request $request, PeminjamanAlat $peminjaman)
    {
        if ($peminjaman->status === 'Dikembalikan') {
            return back()->with('error', 'Peminjaman ini sudah selesai.');
        }

        $data = $request->validate([
            'tanggal_kembali' => 'required|date|after_or_equal:' . $peminjaman->tanggal_pinjam->toDateString(),
            'kondisi_masuk' => 'required|string|max:255',
            'catatan_kembali' => 'nullable|string|max:1000',
        ]);

        $catatan = trim(($peminjaman->catatan ? $peminjaman->catatan . "\n" : '') . ($data['catatan_kembali'] ?? '')) ?: null;
        $peminjaman->update([
            'tanggal_kembali' => $data['tanggal_kembali'],
            'kondisi_masuk' => $data['kondisi_masuk'],
            'catatan' => $catatan,
            'status' => 'Dikembalikan',
        ]);

        return back()->with('success', 'Pengembalian alat berhasil dicatat.');
    }
}
