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
        return [
            'foto_before_1' => $this->foto_before_1 ? asset('storage/' . $this->foto_before_1) : ($this->foto_1 ? asset('storage/' . $this->foto_1) : null),
            'foto_before_2' => $this->foto_before_2 ? asset('storage/' . $this->foto_before_2) : ($this->foto_2 ? asset('storage/' . $this->foto_2) : null),
            'foto_before_3' => $this->foto_before_3 ? asset('storage/' . $this->foto_before_3) : ($this->foto_3 ? asset('storage/' . $this->foto_3) : null),
            'foto_before_4' => $this->foto_before_4 ? asset('storage/' . $this->foto_before_4) : ($this->foto_4 ? asset('storage/' . $this->foto_4) : null),
            'foto_after_1'  => $this->foto_after_1 ? asset('storage/' . $this->foto_after_1) : null,
            'foto_after_2'  => $this->foto_after_2 ? asset('storage/' . $this->foto_after_2) : null,
            'foto_after_3'  => $this->foto_after_3 ? asset('storage/' . $this->foto_after_3) : null,
            'foto_after_4'  => $this->foto_after_4 ? asset('storage/' . $this->foto_after_4) : null,
            'foto_1'        => $this->foto_before_1 ? asset('storage/' . $this->foto_before_1) : ($this->foto_1 ? asset('storage/' . $this->foto_1) : null),
            'foto_2'        => $this->foto_before_2 ? asset('storage/' . $this->foto_before_2) : ($this->foto_2 ? asset('storage/' . $this->foto_2) : null),
            'foto_3'        => $this->foto_before_3 ? asset('storage/' . $this->foto_before_3) : ($this->foto_3 ? asset('storage/' . $this->foto_3) : null),
            'foto_4'        => $this->foto_before_4 ? asset('storage/' . $this->foto_before_4) : ($this->foto_4 ? asset('storage/' . $this->foto_4) : null),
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
