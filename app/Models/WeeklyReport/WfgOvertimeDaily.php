<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Model;

class WfgOvertimeDaily extends Model
{
    protected $table = 'wfg_overtime_dailies';

    protected $fillable = [
        'tanggal',
        'total_man_power',
        'total_jam',
        'total_index',
        'created_by',
    ];

    protected $casts = [
        'tanggal'         => 'date:Y-m-d',
        'total_man_power' => 'integer',
        'total_jam'       => 'float',
        'total_index'     => 'float',
    ];
}
