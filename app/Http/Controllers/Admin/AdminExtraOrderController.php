<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Booking;
use App\Models\ExtraOrder;
use App\Models\RoomBooking;
use App\Models\ServeItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminExtraOrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function newOrder(Request $request)
    {
        $request->validate([
            'serve_item_id' => 'required|exists:serve_items,id',
            'room_booking_id' => 'nullable|exists:room_bookings,id',
            'booking_id' => 'nullable|exists:bookings,id',
            'quantity' => 'required|numeric|min:0',
            'price' => 'required|numeric|min:0',
        ]);

        DB::beginTransaction();

        // try{
            if($request->booking_id !==null){
                $existBill = Bill::where('booking_id', $request->booking_id)->first();
                $existBooking = Booking::where('id', $request->booking_id)->first();
    
                if (!$existBill){
                    $bill = Bill::create([
                        'customer_id'=> $existBooking->customer_id,
                        'booking_id' => $request->booking_id,
                        'room_booking_id' => $request->room_booking_id,
                    ]);
                    $bill_id = $bill->id;
                }else{
                    $bill_id = $existBill->id;
    
                }
    
                $quantity = $request->quantity ?? 1;
                $price = $request->price;
    
                $existsExtraChargeItem = ExtraOrder::where('bill_id',$bill_id)->where('serve_item_id',$request->serve_item_id)->first();

                if (!$existsExtraChargeItem){
                    $order = ExtraOrder::create([
                        'bill_id' => $bill_id,
                        'serve_item_id' => $request->serve_item_id,
                        'quantity' => $quantity,
                        'price' => $price*$quantity,
                    ]);
                }else{
                    $existsExtraChargeItem->quantity += $quantity;
                    $existsExtraChargeItem->price = $existsExtraChargeItem->quantity * $price;
                    $existsExtraChargeItem->save();
                    $order = $existsExtraChargeItem;
                }
            }else if ($request->room_booking_id !==null){
                $existBill = Bill::where('room_booking_id', $request->room_booking_id)->first();
                $existRoomBooking = RoomBooking::where('id', $request->room_booking_id)->first();

                if (!$existBill){
                    $bill = Bill::create([
                        'customer_id'=> $existRoomBooking->customer_id,
                        'booking_id' => $request->booking_id,
                        'room_booking_id' => $request->room_booking_id,
                    ]);
                    $bill_id = $bill->id;
                }else{
                    $bill_id = $existBill->id;
    
                }
    
                $quantity = $request->quantity ?? 1;
                $price = $request->price;
    
                $existsExtraChargeItem = ExtraOrder::where('bill_id',$bill_id)->where('serve_item_id',$request->serve_item_id)->first();

                if (!$existsExtraChargeItem){
                    $order = ExtraOrder::create([
                        'bill_id' => $bill_id,
                        'serve_item_id' => $request->serve_item_id,
                        'quantity' => $quantity,
                        'price' => $price*$quantity,
                    ]);
                }else{
                    $existsExtraChargeItem->quantity += $quantity;
                    $existsExtraChargeItem->price = $existsExtraChargeItem->quantity * $price;
                    $existsExtraChargeItem->save();
                    $order = $existsExtraChargeItem;
                }
            }
            DB::commit();
            return response()->json([
                'message' => 'Extra order saved successfully',
                'order' => $order
            ], 201);
            
        // }catch(\Exception $e) {
        //     DB::rollBack();
        //     return response()->json([
        //         'error' => 'Failed to save extra order.',
        //         'details' => $e->getMessage()
        //     ], 500);
        // }

    }

    /**
     * Store a newly created resource in storage.
     */
    public function changeQuantity(Request $request)
    {
        $request->validate([
            'bill_id' => 'required|exists:bills,id',
            'item_id' => 'required|exists:serve_items,id',
            'quantity' => 'required|numeric|min:1',
            'operation' => 'required|in:add,remove',
        ]);
        $order = ExtraOrder::where('serve_item_id', $request->item_id)
        ->where('bill_id', $request->bill_id)
        ->first();
        
        $item = ServeItem::find($request->item_id);
        
        if (!$order) {
            return response()->json(['error' => 'Order not found.'], 404);
        }

        DB::beginTransaction();

        if ($request->operation === 'add') {
            $order->quantity += 1;
        } elseif ($request->operation === 'remove') {
            if ($order->quantity > 1) {
                $order->quantity -= 1;
            }
        }
        
        $order->price = $item->price * $order->quantity;
        $order->save();

        DB::commit();
        return response()->json([
            'message' => 'Order saved successfully',
            'quantity' => $order->quantity,
            'price' => $order->price,
        ],201);
    }

    /**
     * Display the specified resource.
     */
    public function deleteOrder(Request $request)
    {
        $request->validate([
            'item_id' => 'required|exists:serve_items,id',
            'bill_id' => 'required|exists:bills,id',
        ]);

        $order = ExtraOrder::where('serve_item_id', $request->item_id)
            ->where('bill_id', $request->bill_id)
            ->first();

        if (!$order) {
            return response()->json(['error' => 'Item not found'], 404);
        }

        $order->delete();

        return response()->json(['massage' => 'Order delete successfully.'],201);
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
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
