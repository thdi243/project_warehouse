<?php

namespace App\Models\Wsp\mrp;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WspMrpItemApprovalModel extends Model
{
    use HasFactory;

    protected $table = 'wsp_mrp_item_approvals';

    protected $fillable = [
        'mrp_request_item_id',
        'mrp_approval_id',
        'status',
        'catatan',
    ];

    public function requestItem()
    {
        return $this->belongsTo(WspMrpRequestItemModel::class, 'mrp_request_item_id');
    }

    public function approval()
    {
        return $this->belongsTo(WspMrpApprovalModel::class, 'mrp_approval_id');
    }
}

