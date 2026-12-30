<?php

namespace App\Models\Wsp\mrp;

use App\Models\User;
use App\Models\Wsp\BarangModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WspMrpRequestItemModel extends Model
{
    use HasFactory;

    protected $table = 'wsp_mrp_request_items';

    protected $fillable = [
        'mrp_request_id',
        'mid',
        'deskripsi',
        'uom',
        'tipe_aksi',
        'status',
        'qty_as_is',
        'qty_requirement',
        'catatan',
        'catatan_approval',
        'status_sap',
        'sap_updated_at',
        'sap_updated_by',
    ];

    protected $casts = [
        'qty_as_is' => 'float',
        'qty_requirement' => 'float',
        'sap_updated_at' => 'datetime',
    ];

    public function request()
    {
        return $this->belongsTo(WspMrpRequestModel::class, 'mrp_request_id');
    }

    public function sapUpdatedByUser()
    {
        return $this->belongsTo(User::class, 'sap_updated_by');
    }

    public function barang()
    {
        return $this->belongsTo(BarangModel::class, 'mid', 'mid_barang');
    }

    public function itemApprovals()
    {
        return $this->hasMany(WspMrpItemApprovalModel::class, 'mrp_request_item_id');
    }
}

