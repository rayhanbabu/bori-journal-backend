<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Waiverinvoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'school_username',
        'waiver_id',
        'invoice_id',
        'waiver_amount',
    ];

    protected $casts = [
        'id' => 'integer',
        'waiver_id' => 'integer',
        'invoice_id' => 'integer',
        'waiver_amount' => 'integer',
    ];

    public function waiver()
    {
        return $this->belongsTo(Waiver::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
