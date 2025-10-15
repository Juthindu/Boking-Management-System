<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExtraCharge extends Model
{
    use HasFactory;

    protected $fillable = [
        'bill_id',
        'reason',
        'charge_price'
    ];

    public function booking(){
        return $this->belongsTo(Booking::class);
    }
}
