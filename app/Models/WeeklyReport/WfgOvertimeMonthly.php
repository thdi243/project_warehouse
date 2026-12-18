<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Model;

class WfgOvertimeMonthly extends Model
{
    protected $table = 'wfg_overtime_monthlies';

    protected $fillable = [
        'year',
        'month',
        'total_jam',
        'total_index',
        'sisa_kuota',
        'pct_overtime',
        'is_manual_override',
        'updated_by',
    ];

    protected $casts = [
        'year'               => 'integer',
        'month'              => 'integer',
        'total_jam'          => 'float',
        'total_index'        => 'float',
        'sisa_kuota'         => 'float',
        'pct_overtime'       => 'float',
        'is_manual_override' => 'boolean',
    ];
}
