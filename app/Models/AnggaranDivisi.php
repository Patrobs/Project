<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class AnggaranDivisi extends Model
{
    use Auditable;

    protected $table = 'anggaran_divisi';
    protected $fillable = ['unit_id', 'tahun', 'anggaran', 'catatan', 'created_by'];
    protected $casts = ['tahun' => 'integer', 'anggaran' => 'decimal:2'];

    public function unit() { return $this->belongsTo(UnitKerjaPemilik::class, 'unit_id', 'unit_id'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
}
