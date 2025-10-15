<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\EmployeeSalary;

class AdminEmployeeSalaryController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function employeeSalaryView(){
        return Inertia::render('Admin/EmployeeSalary/ViewEmployeeSalary');
    }

    public function employeeSalaryCreate(){
        return Inertia::render('Admin/EmployeeSalary/CreateEmployeeSalary');
    }

    public function index()
    {
        $employeeSalaries = EmployeeSalary::with('employee')->get();
        return response()->json($employeeSalaries);
    }

    public function checkSalary(Request $request){
            $request->validate([
                'employee_id' => 'required|exists:employees,id',
                'month' => 'required|string',
                'year' => 'required|integer',
            ]);

            $salary = EmployeeSalary::where('employee_id', $request->employee_id)
                        ->where('month', $request->month)
                        ->where('year', $request->year)
                        ->first();

            return response()->json([
                'salary' => $salary
            ]);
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
            'employee_id'   => 'required|exists:employees,id',
            'basic_salary'  => 'required|numeric',
            'month'  => 'required|string',
            'year'  => 'required',
            'ot'            => 'nullable|numeric',
            'allowances'    => 'nullable|numeric',
            'deduction'     => 'nullable|numeric',
            'reason'        => 'nullable|string',
        ]);

        $validatedData['ot'] = $validatedData['ot'] ?? 0;
        $validatedData['allowances'] = $validatedData['allowances'] ?? 0;
        $validatedData['deduction'] = $validatedData['deduction'] ?? 0;
    
        $validatedData['salary'] = $validatedData['basic_salary'] + $validatedData['ot'] + $validatedData['allowances'] - $validatedData['deduction'];
        
        EmployeeSalary::create($validatedData);
        return response()->json(['message' => 'Salary added successfully.']);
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
    public function edit($id)
    {
        $salary = EmployeeSalary::findOrFail($id);
    
        return Inertia::render('Admin/EmployeeSalary/CreateEmployeeSalary', [
            'salary' => $salary,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validatedData = $request->validate([
            'employee_id'   => 'required|exists:employees,id',
            'basic_salary'  => 'required|numeric',
            'month'         => 'required|string',
            'year'          => 'required',
            'ot'            => 'nullable|numeric',
            'allowances'    => 'nullable|numeric',
            'deduction'     => 'nullable|numeric',
            'reason'        => 'nullable|string',
        ]);
    
        $validatedData['ot'] = $validatedData['ot'] ?? 0;
        $validatedData['allowances'] = $validatedData['allowances'] ?? 0;
        $validatedData['deduction'] = $validatedData['deduction'] ?? 0;
    
        $validatedData['salary'] = $validatedData['basic_salary'] + $validatedData['ot'] + $validatedData['allowances'] - $validatedData['deduction'];
    
        $salary = EmployeeSalary::findOrFail($id);
        $salary->update($validatedData);
    
        return response()->json(['message' => 'Salary updated successfully.']);
    }
    

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $salary = EmployeeSalary::findOrFail($id);
        $salary->delete();
        return response()->json(['message' => 'Salary record deleted successfully.']);
    }
    public function employeeSalaryReport(){
        $salaries = EmployeeSalary::with('employee')->get();
        return view('employee-salary-report', compact('salaries'));
    }
}
