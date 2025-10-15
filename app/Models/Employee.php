<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employee extends Model
{
    use HasFactory;

    protected $fillable = [
        'register_number',
        'name',
        'position',
        'basic_salary',
        'nic',
        'address',
        'mobile_number'
    ];

    public function employeeSalaries(){
        return $this->hasMany(EmployeeSalary::class);
    }
}
