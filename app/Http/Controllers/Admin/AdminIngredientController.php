<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Models\IngredientDetail;
use App\Models\IngredientStock;
use App\Models\MonthlyRecord;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AdminIngredientController extends Controller
{
    /**
     * Display a listing of the resource.
     */

     public function ingredientCategoryCreate(){
        return Inertia::render('Admin/Ingredient/IngredientCategory');
    }


    public function viewIngredients(){
        return Inertia::render('Admin/Ingredient/ViewIngredients');
    } 

    public function createIngredients(){
        return Inertia::render('Admin/Ingredient/CreateIngredients');
    } 

    public function index()
    {
        $ingredients = Ingredient::with('category')->get();
        return response()->json($ingredients);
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
            'name' => 'required|string|max:255',
            'cost' => 'required|numeric|min:0',
            'quantity' => 'numeric|min:0',
        ]);

        $existingIngredient = Ingredient::where('name', $validatedData['name'])
        ->where('ingredient_category_id', $validatedData['ingredient_category_id'])
        ->first();

        if ($existingIngredient) {
            return response()->json([
                'error' => 'Ingredient with this name & category already exists.'
            ], 422);
        }

        DB::beginTransaction();

        $ingredient =  Ingredient::create($validatedData);

        IngredientDetail::create([
            'ingredient_id' => $ingredient->id,
            'cost' => $validatedData['cost'],
            'quantity' => $validatedData['quantity'],
        ]);

        $totalCost = $validatedData['cost'] * $validatedData['quantity'];
        $month = Carbon::now()->format('Y-m');
        $monthlyRecord = MonthlyRecord::firstOrCreate(['month' => $month], ['ingredient_cost' => 0]);
        $monthlyRecord->increment('ingredient_cost', $totalCost);

        IngredientStock::create([
            'ingredient_id' => $ingredient->id,
            'quantity' => $validatedData['quantity'],
        ]);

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
        $ingredient = Ingredient::find($id);
        return Inertia::render('Admin/Ingredient/CreateIngredients', [
            'ingredient' => $ingredient,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $ingredient = Ingredient::findOrFail($id);
        
        $validatedData = $request->validate([
            'ingredient_category_id' => 'required|exists:ingredient_categories,id',
            'name' => 'required|string|max:255|unique:ingredients,name,' . $ingredient->id,
        ]);

    
        $existingIngredient = Ingredient::where('name', $validatedData['name'])
            ->where('ingredient_category_id', $validatedData['ingredient_category_id'])
            ->where('id', '!=', $ingredient->id)
            ->first();
    
        if ($existingIngredient) {
            return response()->json([
                'error' => 'Another ingredient with this name and category already exists.'
            ], 422);
        }
    
        $ingredient->update($validatedData);
    
        return response()->json([
            'message' => 'Ingredient updated successfully!'
        ], 200);
    }
    
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $ingredient = Ingredient::with('ingredientDetails')->findOrFail($id);

        $totalCost = $ingredient->cost * $ingredient->quantity;

        $monthly = MonthlyRecord::where('ingredient_cost', '>=', $totalCost)
            ->orderByDesc('month')
            ->first();
        if ($monthly) {
            $monthly->decrement('ingredient_cost', $totalCost);
        }
    
        if ($ingredient->ingredientDetails && $ingredient->ingredientDetails->quantity == 0) {
            $ingredient->delete();
            return response()->json(['message' => 'Ingredient deleted successfully.']);
        } else {
            return response()->json(['message' => 'Ingredient has stock. Can not deleted.'], 400);
        }
    }

    public function ingredientsReport(){
        $ingredients = Ingredient::with('category')->get();
        return view('ingredients-report', compact('ingredients'));
    }

    // fetch serve item by category
    public function getByCategory(Request $request)
    {
        $request->validate([
            'category_id' => 'required|integer',
            'name' => 'nullable|string'
        ]);
    
        $query = Ingredient::where('ingredient_category_id', $request->category_id);
    
        if ($request->name) {
            $query->where('name', 'LIKE', '%' . $request->name . '%');
        }
    
        return response()->json(
            $query->select('id', 'name')->get()
        );
    }
    

}
