<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryNotification extends Model
{
    protected $table = 'inventory_notifications';
    protected $fillable = ['barang_id', 'jenis', 'judul', 'pesan', 'fingerprint', 'status', 'notified_at'];
    protected $casts = ['notified_at' => 'datetime'];

    public function barang() { return $this->belongsTo(Barang::class, 'barang_id', 'id_barang'); }
}
