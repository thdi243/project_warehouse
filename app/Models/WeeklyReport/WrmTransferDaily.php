<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Model;

class WrmTransferDaily extends Model
{
    protected $table = 'wrm_transfer_dailies';

    protected $fillable = [
        'tanggal',
        'item_name',
        'qty_pallet',
        'created_by',
    ];

    protected $casts = [
        'tanggal'    => 'date:Y-m-d',
        'qty_pallet' => 'integer',
    ];
}
