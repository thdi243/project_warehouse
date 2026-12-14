<?php

namespace App\Models\Tkbm\upah_smu;

use App\Models\Wfg\BongkarMuat;
use Illuminate\Database\Eloquent\Model;

class TkbmUpahSmuItem extends Model
{
    protected $table = 'tkbm_upah_smu_items';

    protected $fillable = [
        'batch_id',
        'wfg_bongkar_muat_id',
        'tanggal',
        'no_ecp',
        'no_truk',
        'no_po',
        'no_ref',
        'no_matdoc',
        'jumlah_tkbm',
        'match_status',
        'net_weight',
        'rp_per_kg',
        'total',
        'fee',
    ];

    protected $casts = [
        'tanggal'     => 'date:Y-m-d',
        'jumlah_tkbm' => 'integer',
        'net_weight'  => 'float',
        'rp_per_kg'   => 'float',
        'total'       => 'float',
        'fee'         => 'float',
    ];

    public function batch()
    {
        return $this->belongsTo(TkbmUpahSmuBatch::class, 'batch_id');
    }

    public function bongkarMuat()
    {
        return $this->belongsTo(BongkarMuat::class, 'wfg_bongkar_muat_id');
    }
}
