<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Customer extends Model
{
    use HasFactory;

    protected $fillable = ([
        'first_name',
        'last_name',
        'email',
        'phone_number',
        'address',
        'nic',
        'booking',
        'cancel_booking'
    ]);

    public function customerBooking(){
        return $this->hasMany(Booking::class);
    }

    public function bills(){
        return $this->hasMany(Bill::class);
    }
}
