<?php

namespace App\Models\WeeklyReport;

use Illuminate\Database\Eloquent\Model;

class WeeklyReportTarget extends Model
{
    protected $table = 'weekly_report_targets';

    protected $fillable = [
        'year',
        'target_outbound_box',
        'actual_ytd_prev_box',
        'target_box_per_mp_bas',
        'mp_bas',
        'mp_smu',
        'mp_bas_detail',
        'overtime_kuota_awal',
        'overtime_jam_kerja',
        'target_note',
        'cover_title',
        'cover_subtitle',
        'cover_presenter',
        'updated_by',
    ];

    protected $casts = [
        'year'                  => 'integer',
        'target_outbound_box'   => 'float',
        'actual_ytd_prev_box'   => 'float',
        'target_box_per_mp_bas' => 'float',
        'mp_bas'                => 'integer',
        'mp_smu'                => 'integer',
        'overtime_kuota_awal'   => 'float',
        'overtime_jam_kerja'    => 'float',
    ];
}
