<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Employee;

class AdminEmployeeController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function employeeView(){
        return Inertia::render('Admin/Employee/ViewEmployee');
    }

    public function employeeCreate(){
        return Inertia::render('Admin/Employee/CreateEmployee');
    }

    public function index()
    {
        $employees = Employee::all();
        return response()->json($employees);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'register_number' => 'required|string|max:255|unique:employees,register_number',
            'name' => 'required|string|max:255',
            'position' => 'required|string|max:255',
            'basic_salary' => 'required|numeric',
            'nic' => 'required|string|unique:employees,nic',
            'address' => 'required|string|max:255',
            'mobile_number' => 'required|string|max:15',
        ]);
    
        $employee = Employee::create($validatedData);
    
        return response()->json(['message' => 'Employee created successfully!'], 201);
    }
    

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $employee = Employee::findOrFail($id);
        return Inertia::render('Admin/Employee/CreateEmployee', [
            'employee' => $employee
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $employee = Employee::findOrFail($id);
    
        $validatedData = $request->validate([
            'register_number' => 'required|string|max:255|unique:employees,register_number,' . $id,
            'name' => 'required|string|max:255',
            'position' => 'required|string|max:255',
            'basic_salary' => 'required|numeric',
            'nic' => 'required|string|unique:employees,nic,' . $id,
            'address' => 'required|string|max:255',
            'mobile_number' => 'required|string|max:15',
        ]);
    
        $employee->update($validatedData);
    
        return response()->json(['message' => 'Employee updated successfully!'], 200);
    }
    

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $employee = Employee::findOrFail($id);
        $employee->delete();
        return response()->json(['message' => 'Employee deleted successfully!'], 200);
    }

    public function employeeReport()
    {
        $employees = Employee::all();
        return view('employees-report', compact('employees'));
    }
}
