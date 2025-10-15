<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\IngredientDetail;
use App\Models\IngredientStock;
use App\Models\MonthlyRecord;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminIngredientDetailController extends Controller
{

    public function addIngredient(){
        return Inertia::render('Admin/Ingredient/AddIngredient');
    }

    public function viewIngredientDetails(){
        return Inertia::render('Admin/Ingredient/ViewIngredientsDetails');
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $details = IngredientDetail::with('ingredient.category')->get();
        return response()->json($details);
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
            'ingredient_category_id' => 'required|exists:ingredient_categories,id',
            'ingredient_id' => 'required|exists:ingredients,id',
            'cost' => 'required|numeric|min:0',
            'quantity' => 'numeric|min:0',
        ]);

        DB::beginTransaction();

        IngredientDetail::create([
            'ingredient_id' => $validatedData['ingredient_id'],
            'cost' => $validatedData['cost'],
            'quantity' => $validatedData['quantity'],
        ]);

        $totalCost = $validatedData['cost'] * $validatedData['quantity'];
        $month = Carbon::now()->format('Y-m');
        $monthlyRecord = MonthlyRecord::firstOrCreate(['month' => $month], ['ingredient_cost' => 0]);
        $monthlyRecord->increment('ingredient_cost', $totalCost);


        $stock = IngredientStock::where('ingredient_id', $validatedData['ingredient_id'])->first();

        if ($stock) {
            $stock->quantity += $validatedData['quantity'];
            $stock->save();
        } else {
            return response()->json([
                'error' => 'Ingredient stock not found.'
            ], 422);
        }

        DB::commit();

        return response()->json(['message' => 'Ingredient created successfully!'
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
        $ingredient = IngredientDetail::with('ingredient.category')->findOrFail($id);
        return Inertia::render('Admin/Ingredient/AddIngredient', [
            'ingredient' => $ingredient
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validatedData = $request->validate([
            'ingredient_category_id' => 'required|exists:ingredient_categories,id',
            'ingredient_id' => 'required|exists:ingredients,id',
            'cost' => 'required|numeric|min:0',
            'quantity' => 'required|numeric|min:0',
        ]);

        $ingredientDetail = IngredientDetail::findOrFail($id);

        $oldTotalCost = $ingredientDetail->cost * $ingredientDetail->quantity;
        $newTotalCost = $validatedData['cost'] * $validatedData['quantity'];
        $month = Carbon::now()->format('Y-m');

        $monthly = MonthlyRecord::firstOrCreate(['month' => $month], ['ingredient_cost' => 0]);
        $monthly->ingredient_cost = ($monthly->ingredient_cost - $oldTotalCost) + $newTotalCost;
        $monthly->save();

        $existingIngredient = Ingredient::where('id', $validatedData['ingredient_id'])
        ->where('ingredient_category_id', $validatedData['ingredient_category_id'])
        ->first();

        if (!$existingIngredient) {
            return response()->json([
                'error' => 'Ingredient with this name & category not exists.'
            ], 422);
        }

        DB::beginTransaction();

        $stock = IngredientStock::where('ingredient_id', $validatedData['ingredient_id'])->first();
    
        if (!$stock) {
            return response()->json([
                'error' => 'Ingredient stock not found.'
            ], 422);
        }

        $oldQuantity = $ingredientDetail->quantity;
        $newQuantity = $validatedData['quantity'];
    
        $stock->quantity = ($stock->quantity - $oldQuantity) + $newQuantity;
        $stock->save();
    
        $ingredientDetail->update([
            'ingredient_id' => $validatedData['ingredient_id'],
            'cost' => $validatedData['cost'],
            'quantity' => $validatedData['quantity'],
        ]);
    
        DB::commit();
    
        return response()->json([
            'message' => 'Ingredient detail updated successfully!'
        ], 200);
    }
    
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $ingredientDetail = IngredientDetail::findOrFail($id);
        $stock = IngredientStock::where('ingredient_id', $ingredientDetail->ingredient_id)->first();
    
        DB::beginTransaction();

        $totalCost = $ingredientDetail->cost * $ingredientDetail->quantity;
        $monthly = MonthlyRecord::where('ingredient_cost', '>=', $totalCost)
                  ->orderByDesc('month')
                  ->first();
        if ($monthly) {
            $monthly->decrement('ingredient_cost', $totalCost);
        }
    
    
        if (!$stock) {
            return response()->json([
                'error' => 'Ingredient stock not found.'
            ], 422);
        }
    
        $stock->quantity -= $ingredientDetail->quantity;
        if ($stock->quantity < 0) {
            return response()->json([
                'error' => 'Cannot delete record. Stock will become unbalanced.'
            ], 422);
        }
        $stock->save();
    
        $ingredientDetail->delete();
    
        DB::commit();
    
        return response()->json([
            'message' => 'Ingredient detail deleted and stock updated successfully.'
        ], 200);
    }
    
    
    public function ingredientsReport(){
        $ingredientDetail = IngredientDetail::with('ingredient')->get();
        return view('ingredient-details-report', compact('ingredientDetail'));
    }
    
}
