<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WlqStockWeekly extends Model
{
    use HasFactory;

    protected $table = 'wlq_stock_weeklies';

    protected $fillable = [
        'week_start',
        'glukosa_max_ton',
        'glukosa_aktual_kg',
        'glukosa_sap_kg',
        'glukosa_hmi_kg',
        'fruktosa_max_ton',
        'fruktosa_aktual_kg',
        'fruktosa_sap_kg',
        'fruktosa_hmi_kg',
        'note',
        'created_by',
    ];

    protected $casts = [
        'week_start'         => 'date',
        'glukosa_max_ton'    => 'float',
        'glukosa_aktual_kg'  => 'float',
        'glukosa_sap_kg'     => 'float',
        'glukosa_hmi_kg'     => 'float',
        'fruktosa_max_ton'   => 'float',
        'fruktosa_aktual_kg' => 'float',
        'fruktosa_sap_kg'    => 'float',
        'fruktosa_hmi_kg'    => 'float',
    ];
}
