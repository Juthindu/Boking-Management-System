<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\MonthlyRecord;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AdminExpenseController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function expenseCreate(){
        return Inertia::render('Admin/Expense/CreateExpenses');
    }

    public function expenseView(){
        return Inertia::render('Admin/Expense/ViewExpenses');
    }

    public function index()
    {
        $expenses = Expense::with('expenseCategory')->get();
        return response()->json($expenses);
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
            'expense_category_id' => 'required|exists:expense_categories,id',
            'description' => 'nullable|string',
            'cost' => 'required|numeric|min:0', 
        ]);

        DB::beginTransaction();
        Expense::create($validatedData);

        $totalCost = $validatedData['cost'];
        $month = Carbon::now()->format('Y-m');
        $monthlyRecord = MonthlyRecord::firstOrCreate(['month' => $month], ['other_expense_cost' => 0]);
        $monthlyRecord->increment('other_expense_cost', $totalCost);
        DB::commit();
        return response()->json(['message' => 'Expense created successfully!'], 201);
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
        $expense = Expense::with('expenseCategory')->find($id);
    
        if (!$expense) {
            return response()->json(['message' => 'Expense not found'], 404);
        }
        return Inertia::render('Admin/Expense/CreateExpenses', [
            'expense' => $expense
        ]);
    }
    
    

    /**
     * Update the specified resource in storage.
     */
/**
 * Update the specified resource in storage.
 */
public function update(Request $request, string $id)
{
    $validatedData = $request->validate([
        'expense_category_id' => 'required|exists:expense_categories,id',
        'description' => 'nullable|string',
        'cost' => 'required|numeric|min:0',
    ]);

    $expense = Expense::find($id);

    DB::beginTransaction();
    $oldTotalCost = $expense->cost;
    $newTotalCost = $validatedData['cost'];
    $month = Carbon::now()->format('Y-m');

    $monthly = MonthlyRecord::firstOrCreate(['month' => $month], ['other_expense_cost' => 0]);
    $monthly->other_expense_cost = ($monthly->other_expense_cost - $oldTotalCost) + $newTotalCost;
    $monthly->save();

    if (!$expense) {
        return response()->json(['message' => 'Expense not found'], 404);
    }
    $expense->update($validatedData);

    DB::commit();
    return response()->json(['message' => 'Expense updated successfully!'], 200);
}


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $expense = Expense::find($id);

        $totalCost = $expense->cost;
        $monthly = MonthlyRecord::where('other_expense_cost', '>=', $totalCost)
                  ->orderByDesc('month')
                  ->first();
        if ($monthly) {
            $monthly->decrement('other_expense_cost', $totalCost);
        }

        if (!$expense) {
            return response()->json(['message' => 'Expense not found'], 404);
        }
        $expense->delete();

        return response()->json(['message' => 'Expense deleted successfully!'], 200);
    }

    public function expensesReport(){
        $expenses = Expense::with('expenseCategory')->get();
        return view('expenses-report', compact('expenses'));
    }
}
