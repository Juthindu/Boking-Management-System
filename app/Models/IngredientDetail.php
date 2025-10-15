<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IngredientDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'ingredient_id',
        'cost',
        'quantity',
    ];

    public function ingredient(){
        return $this->belongsTo(Ingredient::class,'ingredient_id' , 'id');
    }

    public function category()
    {
        return $this->ingredient?->category();
    }
    
}
