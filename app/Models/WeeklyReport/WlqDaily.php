<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WlqDaily extends Model
{
    use HasFactory;

    protected $table = 'wlq_dailies';

    protected $fillable = [
        'tanggal',
        'transfer_glukosa_kg',
        'transfer_hfcs_kg',
        'incoming_glukosa_kg',
        'incoming_hfcs_kg',
        'created_by',
    ];

    protected $casts = [
        'tanggal'             => 'date',
        'transfer_glukosa_kg' => 'float',
        'transfer_hfcs_kg'    => 'float',
        'incoming_glukosa_kg' => 'float',
        'incoming_hfcs_kg'    => 'float',
    ];
}
