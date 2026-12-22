<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WrmSusutMonthly extends Model
{
    use HasFactory;

    protected $table = 'wrm_susut_monthlies';

    protected $fillable = [
        'year',
        'month',
        'material_name',
        'qty_susut',
        'qty_transfer',
        'created_by',
    ];

    protected $casts = [
        'year'         => 'integer',
        'month'        => 'integer',
        'qty_susut'    => 'float',
        'qty_transfer' => 'float',
    ];
}
