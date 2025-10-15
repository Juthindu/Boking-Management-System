<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Package extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'price',
        'check_in_time',
        'check_out_time',
        'package_type',
        'image',
        'bed',
        'guest',
    ];

    public function booking(){
        return $this->hasMany(Booking::class);
    }

    public function packageRooms(){
        return $this->hasMany(PackageRoom::class);
    }

    public function rooms(){
        return $this->hasManyThrough(Room::class,PackageRoom::class,'package_id','id','id','room_id');
    }
}
