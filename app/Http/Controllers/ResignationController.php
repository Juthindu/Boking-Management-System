<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Employee;

class ResignationController extends Controller
{
    //

    public function resignationManagement()
    {

        return Inertia::render('Admin/Resignation/ResignationManagement');
        
    }
    
    public function employeeResignationManagement($employeeId)
    {
        $employee = Employee::where('id', $employeeId)->with('clientEmployee')->first();

    if (!$employee) {
        return redirect()->back()->with('error', 'Employee not found');
    }

    return Inertia::render('Admin/Resignation/ResignationManagement', [
        'employee' => $employee
    ]);
    }
        
    
}
