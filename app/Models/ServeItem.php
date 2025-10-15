<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServeItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'name',
        'code',
        'cost',
        'price'
    ];


    public function extraOrders(){
        return $this->hasMany(ExtraOrder::class);
    }
    
    public function category(){
        return $this->belongsTo(Category::class);
    }

    public function itemQuantity(){
        return $this->hasMany(ServeItemStock::class);
    }

    public function expire(){
        return $this->hasMany(ServeItemStock::class);
    }

    public function itemDetails(){
        return $this->hasMany(ServeItemDetail::class);
    }

}
