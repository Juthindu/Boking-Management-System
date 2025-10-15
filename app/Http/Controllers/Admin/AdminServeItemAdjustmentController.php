<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServeItemAdjustment;
use App\Models\ServeItemStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class AdminServeItemAdjustmentController extends Controller
{
    public function viewAdjustment(){
        return Inertia::render('Admin/ServeItem/ViewAdjustServeItem');
    }

    public function createServeItemAdjustment(){
        return Inertia::render('Admin/ServeItem/CreateServeItemAdjustment');
    }
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $adjustment = ServeItemAdjustment::with('serveItemStock.serveItem')->get();
        return response()->json($adjustment);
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
        $request->validate([
            'category_id' => 'required|integer',
            'serve_item_stock_id' => 'required|integer|exists:serve_item_stocks,id',
            'name' => 'required|string',
            'code' => 'required|string',
            'quantity' => 'required|integer',
            'reason' => 'nullable|string',
            'adjustmentType' => 'required|in:add,remove',
            'adjustmentQuantity' => 'required|integer|min:1',
        ]);
    
        DB::beginTransaction();
    
        try {
            $stock = ServeItemStock::findOrFail($request->serve_item_stock_id);
    
            if ($request->adjustmentType === 'add') {
                $newQuantity = $stock->quantity + $request->adjustmentQuantity;
                $adjustmentQuantity = $request->adjustmentQuantity;
            } else {
                $newQuantity = $stock->quantity - $request->adjustmentQuantity;
                $adjustmentQuantity = -$request->adjustmentQuantity;
    
                if ($newQuantity < 0) {
                    return response()->json([
                        'message' => 'Quantity cannot be negative.'
                    ], 422);
                }
            }
            
            $stock->update([
                'quantity' => $newQuantity,
            ]);

            ServeItemAdjustment::create([
                'serve_item_stock_id' => $stock->id,
                'quantity' => $adjustmentQuantity,
                'reason' => $request->reason ?? '',
            ]);
    
            DB::commit();
    
            return response()->json([
                'message' => 'Stock quantity updated successfully.',
                'new_quantity' => $newQuantity,
            ]);
    
        } catch (\Exception $e) {
            DB::rollBack();
    
            return response()->json([
                'message' => 'Something went wrong: ' . $e->getMessage()
            ], 500);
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
    public function edit($id)
    {
        $adjustment = ServeItemAdjustment::with('serveItemStock.serveItem')->findOrFail($id);

        if (!$adjustment->serveItemStock || !$adjustment->serveItemStock->serveItem) {
            return redirect()->back()->withErrors(['error' => 'Serve Item not found for this adjustment.']);
        }
        return Inertia::render('Admin/ServeItem/CreateServeItemAdjustment', [
            'adjustment' => $adjustment
        ]);
       
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        DB::beginTransaction();
    
        $adjustment = ServeItemAdjustment::findOrFail($id);
        $stock = ServeItemStock::findOrFail($adjustment->serve_item_stock_id);

        if ($adjustment->quantity < 0) {
            $stock->update([
                'quantity' => $stock->quantity + abs($adjustment->quantity),
            ]);
        } else {
            if ($stock->quantity < $adjustment->quantity) {
                return response()->json([
                    'message' => 'Cannot delete adjustment. Not enough stock to revert the quantity.',
                ], 422);
            }

            $stock->update([
                'quantity' => $stock->quantity - $adjustment->quantity,
            ]);
        }

        $adjustment->delete();

        DB::commit();

        return response()->json([
            'message' => 'Adjustment deleted successfully and stock updated.',
        ]);
            
    }

    public function serveItemAdjustmentReport(){
        $adjustments = ServeItemAdjustment::with('serveItemStock.serveItem')->get();
        return view('serve-item-adjustment-report', compact('adjustments'));
    }
    
}
