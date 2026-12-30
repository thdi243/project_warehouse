<?php

namespace App\Models\Wsp\mrp;

use App\Models\User;
use App\Models\Wsp\BarangModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WspMrpMonthlyRecordModel extends Model
{
    use HasFactory;

    protected $table = 'wsp_mrp_monthly_records';

    protected $fillable = [
        'periode_bulan',
        'mid',
        'deskripsi',
        'departemen',
        'no_pr',
        'pr_date',
        'qty_pr',
        'qty_reservasi_3m',
        'has_reservation',
        'status_health',
        'uploaded_by',
    ];

    protected $casts = [
        'pr_date' => 'date',
        'qty_pr' => 'float',
        'qty_reservasi_3m' => 'float',
        'has_reservation' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function barang()
    {
        return $this->belongsTo(BarangModel::class, 'mid', 'mid_barang');
    }
}

