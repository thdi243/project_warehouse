<?php

namespace App\Models\Wsp\mrp;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WspMrpApprovalModel extends Model
{
    use HasFactory;

    protected $table = 'wsp_mrp_approvals';

    protected $fillable = [
        'mrp_request_id',
        'level',
        'role_name',
        'approver_id',
        'status',
        'catatan',
        'ttd',
        'action_at',
        'action_by',
    ];

    protected $casts = [
        'action_at' => 'date:d-m-Y H:i:s',
        'level' => 'integer',
    ];

    public function request()
    {
        return $this->belongsTo(WspMrpRequestModel::class, 'mrp_request_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    public function itemApprovals()
    {
        return $this->hasMany(WspMrpItemApprovalModel::class, 'mrp_approval_id');
    }

    public function actionUser()
    {
        return $this->belongsTo(User::class, 'action_by');
    }
}
