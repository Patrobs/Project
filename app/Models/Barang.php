<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Barang extends Model
{
    use Auditable;

    protected $table = 'barang';
    protected $primaryKey = 'id_barang';
    public $incrementing = true;
    protected $keyType = 'int';

    protected $fillable = [
        'nama_barang',
        'tag_number',
        'merk_tipe',
        'serial_number',
        'warna',
        'ukuran',
        'jenis_inventaris',
        'kategori_barang',
        'satuan',
        'stok_minimum',
        'lokasi',
        'tanggal_perolehan',
        'harga_perolehan',
        'dapat_dipinjam',
        'keterangan',
    ];

    protected $casts = [
        'stok_minimum' => 'decimal:2',
        'tanggal_perolehan' => 'date',
        'harga_perolehan' => 'decimal:2',
        'dapat_dipinjam' => 'boolean',
    ];

    public function monitoring()
    {
        return $this->hasMany(MonPeralatan::class, 'barang_id', 'id_barang');
    }

    public function stokBatches()
    {
        return $this->hasMany(StokBarang::class, 'barang_id', 'id_barang');
    }

    public function stokTersedia()
    {
        return $this->hasMany(StokBarang::class, 'barang_id', 'id_barang')
            ->where('qty_sisa', '>', 0)
            ->where(function ($query) {
                $query->whereNull('tanggal_expired')->orWhereDate('tanggal_expired', '>=', today());
            });
    }

    public function transaksiStok()
    {
        return $this->hasMany(TransaksiStok::class, 'barang_id', 'id_barang');
    }

    public function peminjaman()
    {
        return $this->hasMany(PeminjamanAlat::class, 'barang_id', 'id_barang');
    }

    public function getStokSaatIniAttribute(): float
    {
        if (array_key_exists('total_stok', $this->attributes)) {
            return (float) ($this->attributes['total_stok'] ?? 0);
        }
        return (float) $this->stokTersedia()->sum('qty_sisa');
    }
}
