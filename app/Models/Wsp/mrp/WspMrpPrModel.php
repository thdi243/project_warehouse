<?php

namespace App\Models\Wsp\mrp;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WspMrpPrModel extends Model
{
    use HasFactory;

    protected $table = 'wsp_mrp_prs';

    protected $fillable = [
        'req_date',
        'release_date',
        'purch_req',
        'material',
        'short_text',
        'quantity',
        'un',
        'pgr',
        'batch_upload',
        'uploaded_by',
    ];

    protected $casts = [
        'quantity' => 'float',
        'req_date' => 'date:Y-m-d',
        'release_date' => 'date:Y-m-d',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
