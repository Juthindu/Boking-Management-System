<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RoomBooking extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'room_id',
        'type',
        'check_in_date_and_time',
        'check_out_date_and_time',
        'price',
        'advance_payment',
        'is_cancel',
    ];

    public function customer(){
        return $this->belongsTo(Customer::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function bill() {
        return $this->hasOne(Bill::class);
    }
}
