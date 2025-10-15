<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    use HasFactory;

    protected $fillable = [
        'room_number',
        'room_name',
        'room_type',
        'room_size',
        'single_price',
        'normal_price',
        'description',
        'bedCount',
        'guest', 
        'bedCategory', 
        'status',
        'image1',
        'image2',
        'image3',
        'image4'
    ];

    public function roomPackages(){
        return $this->hasMany(PackageRoom::class);
    }

    public function bookings()
    {
        return $this->hasMany(BookingRoom::class, 'room_id');
    }

}
