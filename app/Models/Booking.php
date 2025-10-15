<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = ([
        'customer_id',
        'package_id',
        'check_in_date_and_time',
        'check_out_date_and_time',
        'price',
        'advance_payment',
        'is_cancel'
    ]);

    public function customer(){
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function package(){
        return $this->belongsTo(Package::class, 'package_id');
    }

    public function bill(){
        return $this->hasOne(Bill::class);
    }

    public function payment(){
        return $this->hasMany(Payment::class);
    }

}
