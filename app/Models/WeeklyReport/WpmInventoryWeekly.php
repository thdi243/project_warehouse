<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Model;

class WpmInventoryWeekly extends Model
{
    protected $table = 'wpm_inventory_weeklies';

    protected $fillable = [
        'week_start',
        'week_end',
        'year',
        'month',
        'week_of_month',
        'week_label',
        'kapasitas_kardus',
        'actual_kardus',
        'kapasitas_pouch',
        'actual_pouch',
        'kapasitas_lain',
        'actual_lain',
        'total_kapasitas',
        'total_actual',
        'pct_kapasitas',
        'note',
        'created_by',
    ];

    protected $casts = [
        'week_start'       => 'date:Y-m-d',
        'week_end'         => 'date:Y-m-d',
        'year'             => 'integer',
        'month'            => 'integer',
        'week_of_month'    => 'integer',
        'kapasitas_kardus' => 'integer',
        'actual_kardus'    => 'integer',
        'kapasitas_pouch'  => 'integer',
        'actual_pouch'     => 'integer',
        'kapasitas_lain'   => 'integer',
        'actual_lain'      => 'integer',
        'total_kapasitas'  => 'integer',
        'total_actual'     => 'integer',
        'pct_kapasitas'    => 'float',
    ];
}
