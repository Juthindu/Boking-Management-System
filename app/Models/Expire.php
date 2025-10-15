<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Expire extends Model
{
    use HasFactory;

    protected $fillable = [
        'serve_item_id',
        'cost',
        'quantity',
    ];

    public function serveItem(){
        return $this->belongsTo(ServeItem::class);
    }
}
