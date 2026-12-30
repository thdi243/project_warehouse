<?php

namespace App\Models\Wsp\mrp;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WspMrpApprovalConfigModel extends Model
{
    use HasFactory;

    protected $table = 'wsp_mrp_approval_configs';

    protected $fillable = [
        'departemen',
        'bagian',
        'level',
        'role_name',
        'approver_id',
        'is_active',
    ];

    protected $casts = [
        'level' => 'integer',
        'is_active' => 'boolean',
    ];

    public function approver()
    {
        return $this->belongsTo(User::class, 'approver_id');
    }
}
