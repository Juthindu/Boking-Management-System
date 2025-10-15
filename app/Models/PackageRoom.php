<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackageRoom extends Model
{
    use HasFactory;

    protected $fillable = [
        'package_id',
        'room_id'
    ];

    public function room()
    {
        return $this->belongsTo(Room::class, 'room_id');
    }
    
    public function package() {
        return $this->belongsTo(Package::class, 'package_id');
    }
}
