<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use App\Http\Controllers\Controller;
use App\Models\MonthlyRecord;
use App\Models\ServeItem;
use App\Models\ServeItemDetail;
use App\Models\ServeItemStock;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminServeItemDetailController extends Controller
{

    public function addServeItem()
    {
        return Inertia::render('Admin/ServeItem/AddServeItem');
    }

    public function addedServeItem()
    {
        return Inertia::render('Admin/ServeItem/AddedServeItem');
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $serveItemDetails = ServeItemDetail::with('serveItem')->get();
        return response()->json($serveItemDetails);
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
            'serve_item_id' => 'required|exists:serve_items,id',
            'name' => 'required|string|max:255',
            'cost' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|numeric|min:0',
            'changePriceMode' => 'boolean',
            'applyPriceTo' => 'required_if:changePriceMode,true|in:all,quantity',
            'newPrice' => 'required_if:changePriceMode,true|min:0',
        ]);

        DB::beginTransaction();
        try{
            if(!$validatedData['changePriceMode']){

                ServeItemDetail::create($validatedData);

                $totalCost = $validatedData['cost'] * $validatedData['quantity'];
                $month = Carbon::now()->format('Y-m');
                $monthlyRecord = MonthlyRecord::firstOrCreate(['month' => $month], ['serve_item_cost' => 0]);
                $monthlyRecord->increment('serve_item_cost', $totalCost);


                $stock = ServeItemStock::where('serve_item_id', $validatedData['serve_item_id'])->where('price', $validatedData['price'])->first();
                if ($stock) {
                    $stock->quantity += $validatedData['quantity'];
                    $stock->save();
                } else {
                    return response()->json(['message' => 'Please check serve item details'], 400);
                }
            } else if($validatedData['changePriceMode']) {
                ServeItemDetail::create([
                    'serve_item_id' => $validatedData['serve_item_id'],
                    'price' => $validatedData['newPrice'],
                    'cost' => $validatedData['cost'],
                    'quantity' => $validatedData['quantity'],
                ]);

                $totalCost = $validatedData['cost'] * $validatedData['quantity'];
                $month = Carbon::now()->format('Y-m');
                $monthlyRecord = MonthlyRecord::firstOrCreate(['month' => $month], ['serve_item_cost' => 0]);
                $monthlyRecord->increment('serve_item_cost', $totalCost);

                if ($validatedData['applyPriceTo'] === 'quantity'){
                    $stock = ServeItemStock::where('serve_item_id', $validatedData['serve_item_id'])->where('price', $validatedData['newPrice'])->first();
                    if ($stock) {
                        $stock->quantity += $validatedData['quantity'];
                        $stock->save();
                    } else {
                        $stock = ServeItemStock::create([
                            'serve_item_id' => $validatedData['serve_item_id'],
                            'price' => $validatedData['newPrice'],
                            'quantity' => $validatedData['quantity'],
                        ]);
                    }
                }
                if ($validatedData['applyPriceTo'] === 'all') {
                    $stocks = ServeItemStock::where('serve_item_id', $validatedData['serve_item_id'])->get();
            
                    $totalQuantity = $stocks->sum('quantity');
                    ServeItemStock::where('serve_item_id', $validatedData['serve_item_id'])->delete();
            
                    ServeItemStock::create([
                        'serve_item_id' => $validatedData['serve_item_id'],
                        'price' => $validatedData['newPrice'],
                        'quantity' => $totalQuantity,
                    ]);

                    $serveItem = ServeItem::find($validatedData['serve_item_id']);
                    if ($serveItem) {
                        $serveItem->price = $validatedData['newPrice'];
                        $serveItem->cost = $validatedData['cost'];
                        $serveItem->save();
                    }
                }
                
            }
            DB::commit();
            return response()->json(['message' => 'Serve Item created successfully!'], 201);
        }catch (\Exception $e) {
            DB::rollback();
            return response()->json(['error' => 'Failed to store serve item.', 'details' => $e->getMessage()], 500);
        }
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
        $serveItem = ServeItemDetail::with('serveItem')->findOrFail($id);
        return Inertia::render('Admin/ServeItem/AddServeItem', [
            'serveItem' => $serveItem
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {

        $validatedData = $request->validate([
            'serve_item_id' => 'required|exists:serve_items,id',
            'name' => 'required|string|max:255',
            'cost' => 'required|numeric|min:0',
            'price' => 'nullable|min:0',
            'quantity' => 'required|numeric|min:0',
            'changePriceMode' => 'boolean',
            'applyPriceTo' => 'required_if:changePriceMode,true|in:all,quantity',
            'newPrice' => 'required_if:changePriceMode,true|min:0',
        ]);
    
        DB::beginTransaction();
    
        try {
            
            $serveItemDetail = ServeItemDetail::findOrFail($id);
            $originalPrice = $serveItemDetail->price;
            $originalQuantity = $serveItemDetail->quantity;

            $oldTotalCost = $serveItemDetail->cost * $serveItemDetail->quantity;
            $newTotalCost = $validatedData['cost'] * $validatedData['quantity'];
            $month = Carbon::now()->format('Y-m');

            $monthly = MonthlyRecord::firstOrCreate(['month' => $month], ['serve_item_cost' => 0]);
            $monthly->serve_item_cost = ($monthly->serve_item_cost - $oldTotalCost) + $newTotalCost;
            $monthly->save();

            $serveItemDetail->update([
                'serve_item_id' => $validatedData['serve_item_id'],
                'name' => $validatedData['name'],
                'cost' => $validatedData['cost'],
                'price' => $validatedData['changePriceMode'] ? $validatedData['newPrice'] : $validatedData['price'],
                'quantity' => $validatedData['quantity'],
            ]);
    
            if (!$validatedData['changePriceMode']) {
                $stock = ServeItemStock::where('serve_item_id', $validatedData['serve_item_id'])
                                       ->where('price', $originalPrice)
                                       ->first();
    
                if ($stock) {
                    $stock->quantity = ($stock->quantity-$originalQuantity) + $validatedData['quantity'];
                    $stock->save();
                } else {
                    return response()->json(['message' => 'Please check serve item details'], 400);
                }
    
            } else {
                if ($validatedData['applyPriceTo'] === 'quantity') {
                    $stock = ServeItemStock::where('serve_item_id', $validatedData['serve_item_id'])
                                           ->where('price', $originalPrice)
                                           ->first();
    
                    if ($stock) {
                        $stock->quantity = ($stock->quantity-$originalQuantity) + $validatedData['quantity'];
                        $stock->price = $validatedData['newPrice'];
                        $stock->save();
                    }
                }
    
                if ($validatedData['applyPriceTo'] === 'all') {
                    $stock = ServeItemStock::where('serve_item_id', $validatedData['serve_item_id'])->get();
                    
                    if ($stock) {
                        $stock->quantity = ($stock->quantity-$originalQuantity) + $validatedData['quantity'];
                        $stock->price = $validatedData['newPrice'];
                        $stock->save();
                    }
                    
                    $serveItem = ServeItem::find($validatedData['serve_item_id']);
                    if ($serveItem) {
                        $serveItem->price = $validatedData['newPrice'];
                        $serveItem->cost = $validatedData['cost'];
                        $serveItem->save();
                    }
                }
            }
    
            DB::commit();
            return response()->json(['message' => 'Serve Item updated successfully!'], 200);
    
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Update failed', 'details' => $e->getMessage()], 500);
        }
    }
    
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        
        $serveItemDetail = ServeItemDetail::findOrFail($id);
        $stock = ServeItemStock::where('serve_item_id', $serveItemDetail->serve_item_id)->first();
        
        DB::beginTransaction();

        $totalCost = $serveItemDetail->cost * $serveItemDetail->quantity;
        $monthly = MonthlyRecord::where('serve_item_cost', '>=', $totalCost)
                  ->orderByDesc('month')
                  ->first();
        if ($monthly) {
            $monthly->decrement('serve_item_cost', $totalCost);
        }
        if (!$stock) {
            DB::rollBack();
            return response()->json(['message' => 'Stock not found for this item.'], 404);
        }
    
        if ($stock->quantity - $serveItemDetail->quantity < 0) {
            DB::rollBack();
            return response()->json(['message' => 'Cannot delete. Stock quantity would be less than zero.'], 400);
        }
        $stock->quantity -= $serveItemDetail->quantity;
        $stock->save();
    
        $serveItemDetail->delete();
    
        DB::commit();
    
        return response()->json(['message' => 'Serve item deleted successfully.'], 200);
    }

    public function serveItemDetailsReport(){
        $serveItemDetails = ServeItemDetail::with('serveItem')->get();
        return view('serve-item-details-report', compact('serveItemDetails'));
    }
    
}
