<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Model;

class WfgThroughputDaily extends Model
{
    protected $table = 'wfg_throughput_dailies';

    protected $fillable = [
        'tanggal',
        'qty_outbound_box',
        'qty_outbound_pallet',
        'qty_inbound_box',
        'qty_inbound_pallet',
        'outbound_smu_box',
        'outbound_smu_pallet',
        'inbound_smu_box',
        'inbound_smu_pallet',
        'jml_mp_bas',
        'jml_mp_smu',
        'jml_mp',
        'total_throughput_box',
        'total_throughput_pallet',
        'created_by',
    ];

    protected $casts = [
        'tanggal'                 => 'date:Y-m-d',
        'qty_outbound_box'        => 'float',
        'qty_outbound_pallet'     => 'float',
        'qty_inbound_box'         => 'float',
        'qty_inbound_pallet'      => 'float',
        'outbound_smu_box'        => 'float',
        'outbound_smu_pallet'     => 'float',
        'inbound_smu_box'         => 'float',
        'inbound_smu_pallet'      => 'float',
        'jml_mp_bas'              => 'integer',
        'jml_mp_smu'              => 'integer',
        'jml_mp'                  => 'integer',
        'total_throughput_box'    => 'float',
        'total_throughput_pallet' => 'float',
    ];
}
