<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bill extends Model
{
    use HasFactory;

        protected $fillable = ([
        'booking_id',
        'customer_id',
        'room_booking_id',
        'total_amount',
        'status',
    ]);

    public function extraOrders(){
        return $this->hasMany(ExtraOrder::class);
    }

    public function extraService(){
        return $this->hasMany(ExtraService::class);
    }

    public function extraCharges(){
        return $this->hasMany(ExtraCharge::class);
    }

    public function booking(){
        return $this->belongsTo(Booking::class,'booking_id');
    }

    public function customer(){
        return $this->belongsTo(Customer::class,'customer_id');
    }

    public function roomBooking(){
        return $this->belongsTo(RoomBooking::class,'room_booking_id');
    }

    public function payment(){
        return $this->hasOne(Payment::class);
    }
}


