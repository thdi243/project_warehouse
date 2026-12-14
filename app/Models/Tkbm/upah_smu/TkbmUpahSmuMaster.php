<?php

namespace App\Models\Tkbm\upah_smu;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class TkbmUpahSmuMaster extends Model
{
    protected $table = 'tkbm_upah_smu_masters';

    protected $fillable = [
        'rp_per_kg',
        'fee_percent',
        'ppn_percent',
        'pph_percent',
        'keterangan',
        'is_active',
        'user_id',
    ];

    protected $casts = [
        'rp_per_kg'   => 'float',
        'fee_percent' => 'float',
        'ppn_percent' => 'float',
        'pph_percent' => 'float',
        'is_active'   => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public static function getActive(): ?self
    {
        return self::where('is_active', true)->latest('id')->first()
            ?? self::latest('id')->first();
    }
}
