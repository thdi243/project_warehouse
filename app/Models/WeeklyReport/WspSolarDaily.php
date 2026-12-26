<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WspSolarDaily extends Model
{
    use HasFactory;

    protected $table = 'wsp_solar_dailies';

    protected $fillable = [
        'tanggal',
        'unit_name',
        'qty_liter',
        'stock_on_hand',
        'catatan',
        'created_by',
    ];

    protected $casts = [
        'tanggal'       => 'date',
        'qty_liter'     => 'float',
        'stock_on_hand' => 'float',
    ];
}
