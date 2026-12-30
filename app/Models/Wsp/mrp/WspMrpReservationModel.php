<?php

namespace App\Models\Wsp\mrp;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WspMrpReservationModel extends Model
{
    use HasFactory;

    protected $table = 'wsp_mrp_reservations';

    protected $fillable = [
        'material',
        'mvt',
        'time',
        'entry_date',
        'pstng_date',
        'quantity',
        'eun',
        'mat_doc',
        'material_description',
        'movement_type_text',
        'order_no',
        'cost_ctr',
        'batch_upload',
        'uploaded_by',
    ];

    protected $casts = [
        'quantity' => 'float',
        'entry_date' => 'date:Y-m-d',
        'pstng_date' => 'date:Y-m-d',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
