<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Booking;
use App\Models\ExtraService;
use App\Models\RoomBooking;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminExtraServiceController extends Controller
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
    public function newService(Request $request)
    {
        $request->validate([
            'service_id' => 'required|exists:services,id',
            'room_booking_id' => 'nullable|exists:room_bookings,id',
            'booking_id' => 'nullable|exists:bookings,id',
        ]);

        if($request->booking_id ==null && $request->room_booking_id ==null){
            return response()->json([
                'error' => 'Please check bill data.'
            ],401);
        }

        $service = Service::findOrFail($request->service_id);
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
    
                $existsExtraService = ExtraService::where('bill_id',$bill_id)->where('service_id',$request->service_id)->first();

                if (!$existsExtraService){
                    $service = ExtraService::create([
                        'bill_id' => $bill_id,
                        'service_id' => $service->id,
                        'price' => $service->price,
                    ]);
                }else{
                     return response()->json([
                        'error' => 'already added.'
                    ]);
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
    
                $existsExtraService = ExtraService::where('bill_id',$bill_id)->where('service_id',$request->service_id)->first();

                if (!$existsExtraService){
                    $service = ExtraService::create([
                        'bill_id' => $bill_id,
                        'service_id' => $service->id,
                        'price' => $service->price,
                    ]);
                }else{
                    return response()->json([
                        'error' => 'already added.'
                    ]);
                }
            }
            DB::commit();
            return response()->json([
                'message' => 'Extra Service saved successfully',
                'service' => $service
            ], 201);
            
        }catch(\Exception $e) {
            DB::rollBack();
            return response()->json([
                'error' => 'Failed to save extra service.',
                'details' => $e->getMessage()
            ], 500);
        }

    }

    /**
     * Store a newly created resource in storage.
     */
    public function deleteService(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:services,id',
            'bill_id' => 'required|exists:bills,id',
        ]);

        $service = ExtraService::where('service_id', $request->id)
            ->where('bill_id', $request->bill_id)
            ->first();

        if (!$service) {
            return response()->json(['error' => 'Item not found'], 404);
        }

        $service->delete();

        return response()->json(['massage' => 'Order delete successfully.'],201);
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
