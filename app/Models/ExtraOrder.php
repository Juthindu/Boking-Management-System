<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExtraOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'serve_item_id',
        'bill_id',
        'quantity',
        'price'
    ];

    public function serveItem(){
        return $this->belongsTo(ServeItem::class, 'serve_item_id');
    }

}
