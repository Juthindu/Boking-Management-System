<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonthlyRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'month',
        'serve_item_cost',
        'ingredient_cost',
        'other_expense_cost',
        'monthly_salaries',
        'monthly_package_advance_sum',
        'monthly_package_sum',
        'monthly_room_advance_sum',
        'monthly_room_sum',
        'all_payment'
    ];
}
