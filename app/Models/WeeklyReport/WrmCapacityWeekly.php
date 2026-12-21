<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Model;

class WrmCapacityWeekly extends Model
{
    protected $table = 'wrm_capacity_weeklies';

    protected $fillable = [
        'week_start',
        'mid',
        'description',
        'row_type',
        'wrm3',
        'wrm5',
        'wrm6',
        'whu_max_ppic',
        'sort_order',
        'created_by',
    ];

    protected $casts = [
        'week_start'   => 'date:Y-m-d',
        'wrm3'         => 'integer',
        'wrm5'         => 'integer',
        'wrm6'         => 'integer',
        'whu_max_ppic' => 'integer',
        'sort_order'   => 'integer',
    ];
}
