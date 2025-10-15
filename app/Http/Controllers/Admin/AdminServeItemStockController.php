<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\ServeItem;
use App\Models\ServeItemStock;

class AdminServeItemStockController extends Controller
{
    /**
     * Display a listing of the resource.
     */

     //serve item stock view
    public function viewStock(){
        return Inertia::render('Admin/ServeItem/ViewServeItemStock');
    } 


    public function index()
    {
        $quantity = ServeItemStock::with('serveItem')->get();
        return response()->json($quantity);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function serveItemStockReport()
    {
        $quantity = ServeItemStock::with('serveItem')->get();
        return view('serve-item-stock-report', compact('quantity'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {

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

    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

        // fetch serve item by category
        public function getByCategoryAndName(Request $request)
        {
            $request->validate([
                'category_id' => 'required|integer',
                'name' => 'nullable|string'
            ]);
        
            $query = ServeItemStock::query()
                ->select('serve_item_stocks.id as stock_id', 'serve_items.id as serve_item_id', 'serve_items.name', 'serve_items.code', 'serve_item_stocks.price', 'serve_item_stocks.quantity')
                ->join('serve_items', 'serve_item_stocks.serve_item_id', '=', 'serve_items.id')
                ->where('serve_items.category_id', $request->category_id);
        
            if ($request->filled('name')) {
                $query->where('serve_items.name', 'LIKE', '%' . $request->name . '%');
            }
        
            return response()->json($query->get());
        }
        
    
        public function getByCategoryAndCode(Request $request)
        {
            $request->validate([
                'category_id' => 'required|integer',
                'code' => 'nullable|string'
            ]);
        
            $query = ServeItemStock::query()
                ->select('serve_item_stocks.id as stock_id', 'serve_items.id as serve_item_id', 'serve_items.name', 'serve_items.code', 'serve_item_stocks.price', 'serve_item_stocks.quantity')
                ->join('serve_items', 'serve_item_stocks.serve_item_id', '=', 'serve_items.id')
                ->where('serve_items.category_id', $request->category_id);
        
            if ($request->filled('code')) {
                $query->where('serve_items.code', 'LIKE', '%' . $request->code . '%');
            }
        
            return response()->json($query->get());
        }
}
