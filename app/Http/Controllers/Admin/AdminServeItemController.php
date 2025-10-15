<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use App\Models\ServeItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\MonthlyRecord;
use App\Models\ServeItemDetail;
use App\Models\ServeItemStock;
use Carbon\Carbon;

class AdminServeItemController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function serveCreateCategory(){
        return Inertia::render('Admin/ServeItem/CreateServeItemCategory');
    }
    public function viewServeItem()
    {
        return Inertia::render('Admin/ServeItem/ViewServeItem');
    }
    public function createServeItem()
    {
        return Inertia::render('Admin/ServeItem/CreateServeItem');
    }

    public function index()
    {
        $serve_items = ServeItem::with('itemQuantity')->get();
        return response()->json($serve_items);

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
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:255',
            'cost' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'quantity' => 'nullable|numeric|min:0',
            'quantityMode' => 'required|in:have,not',
        ]);
    
        DB::beginTransaction();
    
        $serveItem = ServeItem::create($validatedData);
    
        if ($validatedData['quantityMode'] === 'have') {
            ServeItemDetail::create([
                'serve_item_id' => $serveItem->id,
                'cost' => $validatedData['cost'],
                'price' => $validatedData['price'],
                'quantity' => $validatedData['quantity']
            ]);

            $totalCost = $validatedData['cost'] * $validatedData['quantity'];
            $month = Carbon::now()->format('Y-m');
            $monthlyRecord = MonthlyRecord::firstOrCreate(['month' => $month], ['serve_item_cost' => 0]);
            $monthlyRecord->increment('serve_item_cost', $totalCost);
    
            ServeItemStock::create([
                'serve_item_id' => $serveItem->id,
                'price' => $validatedData['price'],
                'quantity' => $validatedData['quantity']
            ]);
        }
    
        DB::commit();
    
        return response()->json(['message' => 'Serve Item created successfully!'], 201);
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
        $serveItem = ServeItem::with('itemQuantity')->findOrFail($id);

        return Inertia::render('Admin/ServeItem/CreateServeItem', [
            'serveItem' => $serveItem
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validatedData = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:255',
        ]);
        
        DB::beginTransaction();
    
        try {
            $serveItem = ServeItem::findOrFail($id);
            $serveItem->update($validatedData);
            DB::commit();

            return response()->json(['message' => 'Serve Item updated successfully!'], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Update failed.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    
    
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $serveItem = ServeItem::findOrFail($id);
    
        if ($serveItem->itemQuantity()->where('quantity', '>', 0)->exists()) {
            return response()->json([
                'message' => 'Cannot delete item. Quantities are not zero.',
            ], 400);
        }
    
        $serveItem->delete();
    
        return response()->json([
            'message' => 'Serve item deleted successfully.'
            ], 201,);
    }

    // fetch serve item by category
    public function getByCategoryAndName(Request $request)
    {
        $request->validate([
            'category_id' => 'required|integer',
            'name' => 'nullable|string'
        ]);
    
        $query = ServeItem::where('category_id', $request->category_id);
    
        if ($request->name) {
            $query->where('name', 'LIKE', '%' . $request->name . '%');
        }
    
        return response()->json(
            $query->select('id', 'name','cost','price','code')->get()
        );
    }

    public function getByCategoryAndCode(Request $request)
    {
        $request->validate([
            'category_id' => 'required|integer',
            'code' => 'nullable|string'
        ]);
    
        $query = ServeItem::where('category_id', $request->category_id);
    
        if ($request->code) {
            $query->where('code', 'LIKE', '%' . $request->code . '%');
        }
    
        return response()->json(
            $query->select('id', 'name','cost','price','code')->get()
        );
    }

    public function getItemByCodeAndName(Request $request)
    {
        $request->validate([
            'category_id' => 'required|integer',
            'name' => 'nullable|string'
        ]);
    
        $query = ServeItem::where('category_id', $request->category_id);
    
        if ($request->code) {
            $query->where('code', 'LIKE', '%' . $request->name . '%');
        }

        if ($request->code) {
            $query->where('name', 'LIKE', '%' . $request->name . '%');
        }
    
        return response()->json(
            $query->select('id', 'name','cost','price','code')->get()
        );
    }

    public function serveItemReport(){
        $serveItems = ServeItem::with('itemQuantity')->get();
        return view('serve-items-report', compact('serveItems'));
    }
    
}
