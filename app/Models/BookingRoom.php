<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BookingRoom extends Model
{
    use HasFactory;

    protected $fillable = ([
        'room_id',
        'booking_id',
        'room_booking_id',
        'check_in_date_and_time',
        'check_out_date_and_time',
    ]);

    public function room() {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function package() {
        return $this->belongsTo(Package::class, 'package_id');
    }

}
