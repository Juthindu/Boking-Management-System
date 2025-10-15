<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\ExpenseCategory;

class AdminExpenseCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function expenseCategoryCreate(){
        return Inertia::render('Admin/Expense/ExpenseCategoryCreate');
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $categories = ExpenseCategory::get();
        return response()->json($categories);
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
            'name' => 'required|string|max:255|unique:expense_categories,name',
        ]);

        ExpenseCategory::create($validatedData);
        return response()->json(['message' => 'Category created successfully!'
            ], 201);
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
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $category = ExpenseCategory::findOrFail($id);

        $validatedData = $request->validate([
            'name' => 'required|string|max:255|unique:expense_categories,name,' . $category->id,
        ]);
    
        $category->update($validatedData);
    
        return response()->json([
            'message' => 'Category updated successfully!'
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $category = ExpenseCategory::with('expenses')->findOrFail($id);

        if ($category->expenses->isEmpty()) {
            $category->delete();
            return response()->json(['message' => 'Category deleted.']);
        } else {
            return response()->json(['message' => 'Category has serve items and was not deleted.'], 400);
        }
    }
    
    public function categoryReport(){
        $categories = ExpenseCategory::get();
        return view('expenses-category-report', compact('categories'));
    }
}