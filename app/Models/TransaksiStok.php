<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class TransaksiStok extends Model
{
    use Auditable;

    protected $table = 'transaksi_stok';
    protected $fillable = [
        'barang_id', 'tipe', 'unit_id', 'tanggal_transaksi', 'qty',
        'harga_satuan', 'nilai_total', 'referensi', 'keterangan', 'created_by',
    ];
    protected $casts = [
        'tanggal_transaksi' => 'date',
        'qty' => 'decimal:2',
        'harga_satuan' => 'decimal:2',
        'nilai_total' => 'decimal:2',
    ];

    public function barang() { return $this->belongsTo(Barang::class, 'barang_id', 'id_barang'); }
    public function unit() { return $this->belongsTo(UnitKerjaPemilik::class, 'unit_id', 'unit_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function details() { return $this->hasMany(TransaksiStokDetail::class, 'transaksi_stok_id'); }
}
