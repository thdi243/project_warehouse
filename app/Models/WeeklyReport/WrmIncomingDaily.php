<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Model;

class WrmIncomingDaily extends Model
{
    protected $table = 'wrm_incoming_dailies';

    protected $fillable = [
        'tanggal',
        'item_name',
        'qty_kg',
        'created_by',
    ];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'qty_kg'  => 'float',
    ];
}
