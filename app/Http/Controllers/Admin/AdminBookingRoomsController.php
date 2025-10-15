<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Booking;
use App\Models\BookingRoom;
use App\Models\RoomBooking;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AdminBookingRoomsController extends Controller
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
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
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

    public function getRoomUsers(Request $request){
        $request->validate([
            'room_id' => 'required|exists:rooms,id',
        ]);

        $roomId = $request->room_id;
        $now = Carbon::now();
        $bookingRoom = BookingRoom::where('room_id', $roomId)
        ->where('check_in_date_and_time', '<=', $now)
        ->where('check_out_date_and_time', '>=', $now)
        ->first();

        if (!$bookingRoom) {
            return response()->json([
                'message' => 'No active booking found for this room.',
            ], 404);
        }
        
        if ($bookingRoom->booking_id) {
            $booking = Booking::with('customer', 'package')
                ->where('id', $bookingRoom->booking_id)
                ->where('is_cancel', false)
                ->first();

            if ($booking) {
                $bill = Bill::with('extraOrders.serveItem', 'extraCharges','extraService.service')->where('booking_id', $booking->id)->first();
                return response()->json([
                    'type' => 'Package',
                    'customer' => $booking->customer,
                    'booking' => $booking,
                    'package' => $booking->package,
                    'bill' => $bill,
                ]);
            }
        }

        if ($bookingRoom->room_booking_id) {
            $roomBooking = RoomBooking::with('customer')
                ->where('id', $bookingRoom->room_booking_id)
                ->where('is_cancel', false)
                ->first();
            if ($roomBooking) {
                $bill = Bill::with('extraOrders.serveItem', 'extraCharges','extraService.service')->where('room_booking_id', $roomBooking->id)->first();
                
                return response()->json([
                    'type' => 'Room',
                    'customer' => $roomBooking->customer,
                    'roomBooking' => $roomBooking,
                    'bill' => $bill,
                ]);
            }
        }

        return response()->json([
            'message' => 'No valid customer booking found for this room.',
        ], 404);
    }
}
