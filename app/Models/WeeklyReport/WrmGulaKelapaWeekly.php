<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Model;

class WrmGulaKelapaWeekly extends Model
{
    protected $table = 'wrm_gula_kelapa_weeklies';

    protected $fillable = [
        'year',
        'week_number',
        'gula_kelapa_b_kg',
        'gula_kelapa_kg',
        'total_transfer_kg',
        'working_days',
        'avg_per_day_kg',
        'created_by',
    ];

    protected $casts = [
        'year'              => 'integer',
        'week_number'       => 'integer',
        'gula_kelapa_b_kg'  => 'float',
        'gula_kelapa_kg'    => 'float',
        'total_transfer_kg' => 'float',
        'working_days'      => 'integer',
        'avg_per_day_kg'    => 'float',
    ];
}
