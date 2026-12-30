<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Model;

class WfgMb51Smu extends Model
{
    protected $table = 'wfg_mb51_smus';

    protected $fillable = [
        'posting_date',
        'mid',
        'material_desc',
        'qty',
        'uom',
        'movement_type',
        'direction',
        'qty_per_pallet',
        'qty_pallet',
        'created_by',
    ];

    protected $casts = [
        'posting_date'   => 'date:Y-m-d',
        'qty'            => 'float',
        'qty_per_pallet' => 'float',
        'qty_pallet'     => 'integer',
    ];
}
