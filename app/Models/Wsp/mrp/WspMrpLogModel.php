<?php

namespace App\Models\Wsp\mrp;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WspMrpLogModel extends Model
{
    use HasFactory;

    protected $table = 'wsp_mrp_logs';

    protected $fillable = [
        'mrp_master_id',
        'mrp_request_id',
        'mid',
        'tipe_aksi',
        'qty_before',
        'qty_after',
        'user_id',
        'keterangan',
    ];

    protected $casts = [
        'qty_before' => 'float',
        'qty_after' => 'float',
    ];

    public function master()
    {
        return $this->belongsTo(WspMrpMasterModel::class, 'mrp_master_id');
    }

    public function request()
    {
        return $this->belongsTo(WspMrpRequestModel::class, 'mrp_request_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
