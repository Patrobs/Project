<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\StokBarang;
use App\Models\TransaksiStok;
use App\Models\TransaksiStokDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InventoryService
{
    public function __construct(private InventoryAlertService $alerts) {}

    public function stockIn(array $data): TransaksiStok
    {
        $trx = DB::transaction(function () use ($data) {
            $barang = Barang::findOrFail($data['barang_id']);
            $qty = (float) $data['qty'];
            $harga = (float) ($data['harga_satuan'] ?? 0);

            $batch = StokBarang::create([
                'barang_id' => $barang->id_barang,
                'kode_batch' => $data['kode_batch'] ?? null,
                'tanggal_masuk' => $data['tanggal_transaksi'],
                'tanggal_expired' => $data['tanggal_expired'] ?? null,
                'qty_awal' => $qty,
                'qty_sisa' => $qty,
                'harga_satuan' => $harga,
                'referensi' => $data['referensi'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $trx = TransaksiStok::create([
                'barang_id' => $barang->id_barang,
                'tipe' => 'MASUK',
                'unit_id' => $data['unit_id'] ?? null,
                'tanggal_transaksi' => $data['tanggal_transaksi'],
                'qty' => $qty,
                'harga_satuan' => $harga,
                'nilai_total' => $qty * $harga,
                'referensi' => $data['referensi'] ?? null,
                'keterangan' => $data['keterangan'] ?? null,
                'created_by' => auth()->id(),
            ]);

            TransaksiStokDetail::create([
                'transaksi_stok_id' => $trx->id,
                'stok_barang_id' => $batch->id,
                'qty' => $qty,
                'harga_satuan' => $harga,
            ]);

            return $trx;
        });

        $this->alerts->checkLowStock($trx->barang_id);
        $this->alerts->checkExpiry();
        return $trx;
    }

    public function stockOut(array $data): TransaksiStok
    {
        $trx = DB::transaction(function () use ($data) {
            $barang = Barang::findOrFail($data['barang_id']);
            $requested = (float) $data['qty'];
            $remaining = $requested;
            $today = $data['tanggal_transaksi'];

            // FIFO: batch tertua dipakai lebih dahulu. Batch yang sudah expired tidak boleh keluar.
            $batches = StokBarang::where('barang_id', $barang->id_barang)
                ->where('qty_sisa', '>', 0)
                ->where(function ($q) use ($today) {
                    $q->whereNull('tanggal_expired')->orWhereDate('tanggal_expired', '>=', $today);
                })
                ->orderBy('tanggal_masuk')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $available = (float) $batches->sum('qty_sisa');
            if ($available < $requested) {
                throw ValidationException::withMessages([
                    'qty' => "Stok layak pakai tidak cukup. Tersedia {$available}, diminta {$requested}. Batch expired tidak dihitung.",
                ]);
            }

            $trx = TransaksiStok::create([
                'barang_id' => $barang->id_barang,
                'tipe' => 'KELUAR',
                'unit_id' => $data['unit_id'] ?? null,
                'tanggal_transaksi' => $today,
                'qty' => $requested,
                'harga_satuan' => 0,
                'nilai_total' => 0,
                'referensi' => $data['referensi'] ?? null,
                'keterangan' => $data['keterangan'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $total = 0.0;
            foreach ($batches as $batch) {
                if ($remaining <= 0) break;
                $take = min($remaining, (float) $batch->qty_sisa);
                $batch->qty_sisa = (float) $batch->qty_sisa - $take;
                $batch->save();

                TransaksiStokDetail::create([
                    'transaksi_stok_id' => $trx->id,
                    'stok_barang_id' => $batch->id,
                    'qty' => $take,
                    'harga_satuan' => $batch->harga_satuan,
                ]);

                $total += $take * (float) $batch->harga_satuan;
                $remaining -= $take;
            }

            $trx->update([
                'harga_satuan' => $requested > 0 ? $total / $requested : 0,
                'nilai_total' => $total,
            ]);

            return $trx;
        });

        $this->alerts->checkLowStock($trx->barang_id);
        return $trx;
    }
}
