<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Model;

class WeeklyPresentation extends Model
{
    protected $table = 'weekly_presentations';

    protected $fillable = [
        'title',
        'year',
        'week_start',
        'update_date',
        'week_label',
        'deck_json',
        'created_by',
        'created_by_name',
    ];

    protected $casts = [
        'year'        => 'integer',
        'week_start'  => 'date:Y-m-d',
        'update_date' => 'date:Y-m-d',
        'deck_json'   => 'array',
    ];
}
