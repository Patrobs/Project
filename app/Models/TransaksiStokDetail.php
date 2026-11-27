<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransaksiStokDetail extends Model
{
    protected $table = 'transaksi_stok_detail';
    protected $fillable = ['transaksi_stok_id', 'stok_barang_id', 'qty', 'harga_satuan'];
    protected $casts = ['qty' => 'decimal:2', 'harga_satuan' => 'decimal:2'];

    public function transaksi() { return $this->belongsTo(TransaksiStok::class, 'transaksi_stok_id'); }
    public function batch() { return $this->belongsTo(StokBarang::class, 'stok_barang_id'); }
}
