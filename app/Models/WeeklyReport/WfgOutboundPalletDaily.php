<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Model;

class WfgOutboundPalletDaily extends Model
{
    protected $table = 'wfg_outbound_pallet_dailies';

    protected $fillable = [
        'tanggal',
        'total_box',
        'uom',
        'total_pallet',
        'qty_mobil',
        'created_by',
    ];

    protected $casts = [
        'tanggal'      => 'date:Y-m-d',
        'total_box'    => 'float',
        'total_pallet' => 'float',
        'qty_mobil'    => 'integer',
    ];
}
