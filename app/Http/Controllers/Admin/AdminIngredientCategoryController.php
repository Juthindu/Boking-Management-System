<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IngredientCategory;
use Illuminate\Http\Request;

class AdminIngredientCategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $ingredient = IngredientCategory::get();
        return response()->json($ingredient);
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
            'name' => 'required|string|max:255|unique:ingredients,name',
        ]);

        IngredientCategory::create($validatedData);
        return response()->json(['message' => 'Ingredient categories created successfully!'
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
        $category = IngredientCategory::findOrFail($id);

        $validatedData = $request->validate([
            'name' => 'required|string|max:255|unique:ingredient_categories,name,' . $category->id,
        ]);
    
        $category->update($validatedData);
    
        return response()->json([
            'message' => 'Ingredient categories updated successfully!'
        ], 200);
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $category = IngredientCategory::with('ingredients')->findOrFail($id);

        if ($category->ingredients && $category->ingredients->isEmpty()) {
            $category->delete();
            return response()->json(['message' => 'Ingredient category deleted.']);
        } else {
            return response()->json(['message' => 'Ingredient category has serve items and was not deleted.'], 400);
        }
    }

    public function categoryReport(){
        $categories = IngredientCategory::get();
        return view('ingredient-category-report', compact('categories'));
    }

}
