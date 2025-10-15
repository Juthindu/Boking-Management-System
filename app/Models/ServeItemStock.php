<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServeItemStock extends Model
{
    use HasFactory;

    protected $fillable = [
        'serve_item_id',
        'price',
        'quantity',
    ];

    public function serveItem(){
        return $this->belongsTo(ServeItem::class);
    }
}
