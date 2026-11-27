<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\Auditable;

class UnitKerjaPemilik extends Model
{
    use Auditable;
    protected $table = 'unit_kerja_pemilik';
    protected $primaryKey = 'unit_id';
    public $incrementing = false; // karena PK char(3)
    protected $keyType = 'string';

    protected $fillable = [
        'unit_id',
        'nama_unit',
        'alamat',
        'penanggung_jawab',
        'no_hp',
        'email',
        'status',
    ];

    public function monitorings()
    {
        return $this->hasMany(MonPeralatan::class, 'unit_id');
    }

}
