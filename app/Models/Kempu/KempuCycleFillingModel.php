<?php

namespace App\Models\Kempu;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KempuCycleFillingModel extends Model
{
    use HasFactory;

    protected $table = 'kempu_cycle_fillings';

    protected $fillable = [
        'kempu_master_id',
        'id_kempu',
        'reused_count',
        'has_barcode',
        'has_rfid',
        'has_nti',
        'no_po',
        'foto_1',
        'foto_2',
        'foto_3',
        'foto_4',
        'foto_before_1',
        'foto_before_2',
        'foto_before_3',
        'foto_before_4',
        'foto_after_1',
        'foto_after_2',
        'foto_after_3',
        'foto_after_4',
        'is_draft',
        'filled_at',
        'created_by',
    ];

    protected $casts = [
        'reused_count' => 'integer',
        'has_barcode'  => 'boolean',
        'has_rfid'     => 'boolean',
        'has_nti'      => 'boolean',
        'is_draft'     => 'boolean',
        'filled_at'    => 'datetime',
    ];

    protected $appends = [
        'photo_urls',
    ];

    public function getPhotoUrlsAttribute(): array
    {
        $fb1 = MasterKempuModel::resolvePhotoUrl($this->foto_before_1 ?: $this->foto_1);
        $fb2 = MasterKempuModel::resolvePhotoUrl($this->foto_before_2 ?: $this->foto_2);
        $fb3 = MasterKempuModel::resolvePhotoUrl($this->foto_before_3 ?: $this->foto_3);
        $fb4 = MasterKempuModel::resolvePhotoUrl($this->foto_before_4 ?: $this->foto_4);

        return [
            'foto_before_1' => $fb1,
            'foto_before_2' => $fb2,
            'foto_before_3' => $fb3,
            'foto_before_4' => $fb4,
            'foto_after_1'  => MasterKempuModel::resolvePhotoUrl($this->foto_after_1),
            'foto_after_2'  => MasterKempuModel::resolvePhotoUrl($this->foto_after_2),
            'foto_after_3'  => MasterKempuModel::resolvePhotoUrl($this->foto_after_3),
            'foto_after_4'  => MasterKempuModel::resolvePhotoUrl($this->foto_after_4),
            'foto_1'        => $fb1,
            'foto_2'        => $fb2,
            'foto_3'        => $fb3,
            'foto_4'        => $fb4,
        ];
    }

    public function masterKempu()
    {
        return $this->belongsTo(MasterKempuModel::class, 'kempu_master_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
