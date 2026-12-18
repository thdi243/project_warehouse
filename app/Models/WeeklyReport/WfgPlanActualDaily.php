<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Model;

class WfgPlanActualDaily extends Model
{
    protected $table = 'wfg_plan_actual_dailies';

    protected $fillable = [
        'tanggal',
        'scm_plan_box',
        'outbound_bas_box',
        'outbound_bas_pallet',
        'outbound_smu_box',
        'outbound_smu_pallet',
        'outbound_total_box',
        'outbound_total_pallet',
        'qty_mobil',
        'created_by',
    ];

    protected $casts = [
        'tanggal'               => 'date:Y-m-d',
        'scm_plan_box'          => 'float',
        'outbound_bas_box'      => 'float',
        'outbound_bas_pallet'   => 'float',
        'outbound_smu_box'      => 'float',
        'outbound_smu_pallet'   => 'float',
        'outbound_total_box'    => 'float',
        'outbound_total_pallet' => 'float',
        'qty_mobil'             => 'integer',
    ];
}
