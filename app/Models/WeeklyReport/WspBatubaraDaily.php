<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WspBatubaraDaily extends Model
{
    use HasFactory;

    protected $table = 'wsp_batubara_dailies';

    protected $fillable = [
        'tanggal',
        'qty',
        'cancel_qty',
        'total_reservasi',
        'stock_on_hand',
        'created_by',
    ];

    protected $casts = [
        'tanggal'         => 'date',
        'qty'             => 'float',
        'cancel_qty'      => 'float',
        'total_reservasi' => 'float',
        'stock_on_hand'   => 'float',
    ];
}
