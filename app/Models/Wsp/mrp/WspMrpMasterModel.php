<?php

namespace App\Models\Wsp\mrp;

use App\Models\User;
use App\Models\Wsp\BarangModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WspMrpMasterModel extends Model
{
    use HasFactory;

    protected $table = 'wsp_mrp_master';

    protected $fillable = [
        'mid',
        'deskripsi',
        'uom',
        'departemen',
        'bagian',
        'qty_mrp',
        'usage_3m',
        'notes',
        'status_health',
        'has_reservation_3m',
        'last_reservation_check_at',
        'last_pr_number',
        'last_pr_date',
        'last_updated_by',
    ];

    protected $casts = [
        'qty_mrp' => 'float',
        'has_reservation_3m' => 'boolean',
        'last_reservation_check_at' => 'datetime',
        'last_pr_date' => 'date:d-m-Y',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'last_updated_by');
    }

    public function barang()
    {
        return $this->belongsTo(BarangModel::class, 'mid', 'mid_barang');
    }

    public function logs()
    {
        return $this->hasMany(WspMrpLogModel::class, 'mrp_master_id')->latest();
    }
}
