<?php

namespace App\Models\Tkbm\upah_smu;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TkbmUpahSmuBatch extends Model
{
    protected $table = 'tkbm_upah_smu_batches';

    protected $fillable = [
        'no_dok',
        'rev',
        'tanggal_dokumen',
        'periode_start',
        'periode_end',
        'periode_label',
        'grup',
        'master_id',
        'rp_per_kg',
        'fee_percent',
        'ppn_percent',
        'pph_percent',
        'total_rows',
        'total_net_weight',
        'total_upah',
        'total_fee',
        'ppn_amount',
        'pph_amount',
        'grand_total',
        'ecp_filename',
        'sap_filename',
        'catatan',
        'created_by',
    ];

    protected $casts = [
        'tanggal_dokumen'  => 'date:Y-m-d',
        'periode_start'    => 'date:Y-m-d',
        'periode_end'      => 'date:Y-m-d',
        'rp_per_kg'        => 'float',
        'fee_percent'      => 'float',
        'ppn_percent'      => 'float',
        'pph_percent'      => 'float',
        'total_rows'       => 'integer',
        'total_net_weight' => 'float',
        'total_upah'       => 'float',
        'total_fee'        => 'float',
        'ppn_amount'       => 'float',
        'pph_amount'       => 'float',
        'grand_total'      => 'float',
    ];

    public function items()
    {
        return $this->hasMany(TkbmUpahSmuItem::class, 'batch_id')->orderBy('tanggal', 'asc')->orderBy('id', 'asc');
    }

    public function master()
    {
        return $this->belongsTo(TkbmUpahSmuMaster::class, 'master_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
