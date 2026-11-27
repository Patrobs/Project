<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class StokBarang extends Model
{
    use Auditable;

    protected $table = 'stok_barang';
    protected $fillable = [
        'barang_id', 'kode_batch', 'tanggal_masuk', 'tanggal_expired',
        'qty_awal', 'qty_sisa', 'harga_satuan', 'referensi', 'created_by',
    ];
    protected $casts = [
        'tanggal_masuk' => 'date',
        'tanggal_expired' => 'date',
        'qty_awal' => 'decimal:2',
        'qty_sisa' => 'decimal:2',
        'harga_satuan' => 'decimal:2',
    ];

    public function barang() { return $this->belongsTo(Barang::class, 'barang_id', 'id_barang'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
