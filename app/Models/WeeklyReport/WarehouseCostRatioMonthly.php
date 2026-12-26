<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WarehouseCostRatioMonthly extends Model
{
    use HasFactory;

    protected $table = 'warehouse_cost_ratio_monthlies';

    protected $fillable = [
        'year',
        'month',
        'total_cost',
        'cost_pareto',
        'pgi_value',
        'created_by',
    ];

    protected $casts = [
        'year'        => 'integer',
        'month'       => 'integer',
        'total_cost'  => 'float',
        'cost_pareto' => 'float',
        'pgi_value'   => 'float',
    ];
}
