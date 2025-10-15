<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ingredient extends Model
{
    use HasFactory;

    protected $fillable = [
        'ingredient_category_id',
        'name',
    ];

    public function category(){
        return $this->belongsTo(IngredientCategory::class, 'ingredient_category_id', 'id');
    }

    public function ingredientDetails(){
        return $this->hasOne(IngredientDetail::class);
    }

    public function ingredientQuantity(){
        return $this->hasOne(IngredientStock::class);
    }
}
