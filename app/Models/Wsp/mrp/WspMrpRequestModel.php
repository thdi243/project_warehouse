<?php

namespace App\Models\Wsp\mrp;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WspMrpRequestModel extends Model
{
    use HasFactory;

    protected $table = 'wsp_mrp_requests';

    protected $fillable = [
        'no_doc',
        'request_date',
        'user_id',
        'departemen',
        'bagian',
        'status',
        'status_sap',
        'catatan',
        'completed_at',
        'completed_by',
    ];

    protected $casts = [
        'request_date' => 'date:d-m-Y',
        'completed_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function completedByUser()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    public function items()
    {
        return $this->hasMany(WspMrpRequestItemModel::class, 'mrp_request_id');
    }

    public function approvals()
    {
        return $this->hasMany(WspMrpApprovalModel::class, 'mrp_request_id')->orderBy('level', 'asc');
    }

    public function logs()
    {
        return $this->hasMany(WspMrpLogModel::class, 'mrp_request_id')->latest();
    }
}
