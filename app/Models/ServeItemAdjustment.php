<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServeItemAdjustment extends Model
{
    use HasFactory;

    protected $fillable = [
        'serve_item_stock_id',
        'quantity',
        'reason',
    ];

    public function serveItemStock(){
        return $this->belongsTo(ServeItemStock::class);
    }  
}
