<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Booking;
use App\Models\ExtraCharge;
use App\Models\RoomBooking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminExtraChargeController extends Controller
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
    public function newCharge(Request $request)
    {
        $request->validate([
            'room_booking_id' => 'nullable|exists:room_bookings,id',
            'booking_id' => 'nullable|exists:bookings,id',
            'reason' => 'required',
            'charge_price' => 'required|numeric|min:0',
        ]);
        DB::beginTransaction();

        try{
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
    
                $inquiry = ExtraCharge::create([
                    'bill_id' => $bill_id,
                    'reason' => $request->reason,
                    'charge_price' => $request->charge_price,
                ]);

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

                $inquiry = ExtraCharge::create([
                    'bill_id' => $bill_id,
                    'reason' => $request->reason,
                    'charge_price' => $request->charge_price,
                ]);

            }else {
                return response()->json([
                    'error' => 'Either booking_id or room_booking_id is required.'
                ], 422);
            }
            DB::commit();
            return response()->json([
                'message' => 'Extra inquiry saved successfully',
                'inquiry' => $inquiry,
            ], 201);
            
        }catch(\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to save extra order.',
                'details' => $e->getMessage()
            ], 500);
        }

    }

    public function deleteInquiry(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:extra_charges,id',
        ]);

        $inquiry = ExtraCharge::find($request->id);

        if (!$inquiry) {
            return response()->json(['error' => 'Inquiry not found'], 404);
        }

        $inquiry->delete();

        return response()->json(['massage' => 'Inquiry removed successfully.'],201);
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
