<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonPeralatan extends Model
{
    use HasFactory, Auditable;

    protected $table = 'mon_peralatan';
    protected $primaryKey = 'id_mon';

    protected $fillable = [
        'barang_id',
        'kondisi',
        'status',
        'no_sertifikat_kalibrasi',
        'interval_kalibrasi',
        'tanggal_kalibrasi',
        'tanggal_berakhir_kalibrasi',
        'jenis_kalibrasi',
        'range_kapasitas',
        'faktor_koreksi',
        'signifikan',
        'unit_id',
        'lembaga_id',
        'tanggal_maintenance_terakhir',
        'interval_maintenance_hari',
        'tanggal_maintenance_berikutnya',
        'catatan_maintenance',
    ];

    protected $casts = [
        'tanggal_maintenance_terakhir' => 'date',
        'tanggal_maintenance_berikutnya' => 'date',
        'interval_maintenance_hari' => 'integer',
    ];

    public function barang()
    {
        return $this->belongsTo(Barang::class, 'barang_id', 'id_barang');
    }

    public function unit()
    {
        return $this->belongsTo(UnitKerjaPemilik::class, 'unit_id', 'unit_id');
    }

    public function lembaga()
    {
        return $this->belongsTo(LembagaKalibrasi::class, 'lembaga_id', 'lembaga_id');
    }
}
