<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WeeklyImprovement extends Model
{
    use HasFactory;

    protected $table = 'weekly_improvements';

    protected $fillable = [
        'category',
        'title',
        'before_image_path',
        'after_image_path',
        'before_text',
        'after_text',
        'is_active',
        'sort_order',
        'created_by',
    ];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];
}
