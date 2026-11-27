<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\InventoryNotification;
use App\Models\MonPeralatan;
use App\Models\StokBarang;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

class InventoryAlertService
{
    public function checkAll(): array
    {
        return [
            'low_stock' => $this->checkLowStock(),
            'expiry' => $this->checkExpiry(),
            'maintenance' => $this->checkMaintenance(),
        ];
    }

    public function checkLowStock(?int $barangId = null): int
    {
        $query = Barang::query()
            ->where('jenis_inventaris', 'Habis Pakai')
            ->where('stok_minimum', '>', 0)
            ->withSum('stokTersedia as total_stok', 'qty_sisa');

        if ($barangId) $query->where('id_barang', $barangId);
        $created = 0;

        foreach ($query->get() as $barang) {
            $stock = (float) ($barang->total_stok ?? 0);
            if ($stock > (float) $barang->stok_minimum) continue;

            $fingerprint = 'low-stock:' . $barang->id_barang . ':' . number_format($stock, 2, '.', '') . ':' . number_format((float) $barang->stok_minimum, 2, '.', '');
            $notification = InventoryNotification::firstOrCreate(
                ['fingerprint' => $fingerprint],
                [
                    'barang_id' => $barang->id_barang,
                    'jenis' => 'Stok Minimum',
                    'judul' => 'Stok minimum: ' . $barang->nama_barang,
                    'pesan' => "Stok saat ini {$stock} {$barang->satuan}, batas minimum {$barang->stok_minimum} {$barang->satuan}. Mohon proses pengadaan.",
                    'notified_at' => now(),
                ]
            );

            if ($notification->wasRecentlyCreated) {
                $created++;
                $this->sendProcurementAlert($notification->judul, $notification->pesan);
            }
        }

        return $created;
    }

    public function checkExpiry(?int $days = null): int
    {
        $days ??= (int) config('inventory.expiry_reminder_days', 30);
        $until = now()->addDays($days)->toDateString();
        $created = 0;

        $batches = StokBarang::with('barang')
            ->where('qty_sisa', '>', 0)
            ->whereNotNull('tanggal_expired')
            ->whereDate('tanggal_expired', '<=', $until)
            ->get();

        foreach ($batches as $batch) {
            $expired = $batch->tanggal_expired->isPast();
            $fingerprint = 'expiry:' . $batch->id . ':' . $batch->tanggal_expired->format('Y-m-d');
            $notification = InventoryNotification::firstOrCreate(
                ['fingerprint' => $fingerprint],
                [
                    'barang_id' => $batch->barang_id,
                    'jenis' => $expired ? 'Expired' : 'Mendekati Expired',
                    'judul' => ($expired ? 'Bahan expired: ' : 'Masa expired mendekat: ') . $batch->barang?->nama_barang,
                    'pesan' => 'Batch ' . ($batch->kode_batch ?: '-') . ' memiliki sisa ' . $batch->qty_sisa . ' ' . ($batch->barang?->satuan ?: '') . ' dengan tanggal expired ' . $batch->tanggal_expired->format('d-m-Y') . '.',
                    'notified_at' => now(),
                ]
            );
            if ($notification->wasRecentlyCreated) $created++;
        }

        return $created;
    }

    public function checkMaintenance(?int $days = null): int
    {
        $days ??= (int) config('inventory.maintenance_reminder_days', 14);
        $until = now()->addDays($days)->toDateString();
        $created = 0;

        $items = MonPeralatan::with('barang')
            ->whereNotNull('tanggal_maintenance_berikutnya')
            ->whereDate('tanggal_maintenance_berikutnya', '<=', $until)
            ->get();

        foreach ($items as $item) {
            $fingerprint = 'maintenance:' . $item->id_mon . ':' . optional($item->tanggal_maintenance_berikutnya)->format('Y-m-d');
            $notification = InventoryNotification::firstOrCreate(
                ['fingerprint' => $fingerprint],
                [
                    'barang_id' => $item->barang_id,
                    'jenis' => 'Maintenance',
                    'judul' => 'Jadwal maintenance: ' . $item->barang?->nama_barang,
                    'pesan' => 'Maintenance berikutnya dijadwalkan pada ' . optional($item->tanggal_maintenance_berikutnya)->format('d-m-Y') . '. Kondisi terakhir: ' . $item->kondisi . '.',
                    'notified_at' => now(),
                ]
            );
            if ($notification->wasRecentlyCreated) $created++;
        }

        return $created;
    }

    private function sendProcurementAlert(string $subject, string $message): void
    {
        try {
            $email = config('inventory.procurement_email');
            if ($email) {
                Mail::raw($message, fn ($mail) => $mail->to($email)->subject('[SIMIK] ' . $subject));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        try {
            $webhook = config('inventory.whatsapp_webhook');
            if ($webhook) {
                Http::timeout(8)->post($webhook, [
                    'to' => config('inventory.procurement_whatsapp'),
                    'message' => "[SIMIK] {$subject}\n{$message}",
                ]);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
