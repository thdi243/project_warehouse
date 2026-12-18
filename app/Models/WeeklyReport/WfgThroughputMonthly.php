<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Model;

class WfgThroughputMonthly extends Model
{
    protected $table = 'wfg_throughput_monthlies';

    protected $fillable = [
        'year',
        'month',
        'period_code',
        'qty_outbound_box',
        'qty_outbound_pallet',
        'qty_inbound_box',
        'qty_inbound_pallet',
        'outbound_smu_box',
        'inbound_smu_box',
        'total_throughput_box',
        'total_throughput_pallet',
        'box_per_mp_all',
        'box_per_mp_bas',
        'is_manual_override',
        'updated_by',
    ];

    protected $casts = [
        'year'                    => 'integer',
        'month'                   => 'integer',
        'qty_outbound_box'        => 'float',
        'qty_outbound_pallet'     => 'float',
        'qty_inbound_box'         => 'float',
        'qty_inbound_pallet'      => 'float',
        'outbound_smu_box'        => 'float',
        'inbound_smu_box'         => 'float',
        'total_throughput_box'    => 'float',
        'total_throughput_pallet' => 'float',
        'box_per_mp_all'          => 'float',
        'box_per_mp_bas'          => 'float',
        'is_manual_override'      => 'boolean',
    ];
}
