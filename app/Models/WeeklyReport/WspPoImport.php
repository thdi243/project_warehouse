<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WspPoImport extends Model
{
    use HasFactory;

    protected $table = 'wsp_po_imports';

    protected $fillable = [
        'no_po',
        'mid',
        'deskripsi',
        'qty',
        'uom',
        'no_pr',
        'pr_date',
        'penjelasan',
        'image_path',
        'status',
        'sort_order',
        'created_by',
    ];

    protected $casts = [
        'pr_date' => 'date',
        'qty' => 'float',
        'sort_order' => 'integer',
    ];
}
