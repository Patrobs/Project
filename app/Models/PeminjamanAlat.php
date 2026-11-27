<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class PeminjamanAlat extends Model
{
    use Auditable;

    protected $table = 'peminjaman_alat';
    protected $fillable = [
        'barang_id', 'nama_peminjam', 'unit_id', 'jumlah', 'tanggal_pinjam',
        'rencana_kembali', 'tanggal_kembali', 'status', 'kondisi_keluar',
        'kondisi_masuk', 'catatan', 'created_by',
    ];
    protected $casts = [
        'tanggal_pinjam' => 'date',
        'rencana_kembali' => 'date',
        'tanggal_kembali' => 'date',
        'jumlah' => 'integer',
    ];

    public function barang() { return $this->belongsTo(Barang::class, 'barang_id', 'id_barang'); }
    public function unit() { return $this->belongsTo(UnitKerjaPemilik::class, 'unit_id', 'unit_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
