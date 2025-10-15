<?php

namespace App\Http\Controllers\Admin;

use Carbon\Carbon;
use App\Models\Bill;
use App\Models\Room;
use Inertia\Inertia;
use App\Models\Customer;
use App\Models\BookingRoom;
use App\Models\RoomBooking;
use Illuminate\Http\Request;
use App\Models\MonthlyRecord;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\Support\ValidatedData;

class AdminRoomBookingController extends Controller
{

    public function bookingView(){
        return Inertia::render('Admin/Booking/ViewRoomBooking');
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $booking = RoomBooking::with(['customer','room'])->orderBy('created_at', 'desc')->get();
        return response()->json($booking);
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
            'customer_id' => 'required|exists:customers,id',
            'room_id' => 'required|exists:rooms,id',
            'type' => 'required',
            'check_in_date_and_time' => 'required|date',
            'check_out_date_and_time' => 'required|date|after:check_in_date_and_time',
            'price' => 'required|numeric|min:0',
            'advance_payment' => 'nullable|numeric|min:0',
        ]);
    
        $customer = Customer::findOrFail($validatedData['customer_id']);
        DB::beginTransaction();
        
    
        $booking = RoomBooking::create($validatedData);
        $roomToUpdate = Room::find($validatedData['room_id']);
        if ($roomToUpdate->status == 1) {

            $bookingRoom = BookingRoom::create([
                'room_id' => $roomToUpdate->id,
                'room_booking_id' => $booking->id,
                'check_in_date_and_time' => $validatedData['check_in_date_and_time'],
                'check_out_date_and_time' => $validatedData['check_out_date_and_time'],
            ]);

            Bill::create([
                'booking_id' => null,
                'customer_id' => $customer->id,
                'room_booking_id' => $booking->id,
            ]);
            
            $month = Carbon::now()->format('Y-m');
            $monthlyRecord = MonthlyRecord::firstOrCreate(['month' => $month], ['monthly_room_advance_sum' => 0]);
            $monthlyRecord->increment('monthly_room_advance_sum', $validatedData['advance_payment']);
            
        }else{
            DB::rollBack();
            return response()->json(['message' => 'Room is not available'], 400);
        }
    
        DB::commit();
        return response()->json([
            'message' => 'Booking created successfully'
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    public function advancePayment(Request $request){

        $validatedData = $request->validate([
            'advance_payment' => 'required|integer',
            'booking_id' => 'required|exists:bookings,id'
        ]);
        
        $booking = RoomBooking::findOrFail($validatedData['booking_id']);
        $totalAdvance = $booking->advance_payment + $validatedData['advance_payment'];

        $month = Carbon::now()->format('Y-m');
        $monthlyRecord = MonthlyRecord::firstOrCreate(['month' => $month], ['monthly_room_advance_sum' => 0]);
        $monthlyRecord->increment('monthly_room_advance_sum', $validatedData['advance_payment']);

        if($totalAdvance>$booking->price){
            return response()->json([
                'error' => 'Advance payment exceeds total room amount'
            ],401);
        }
        $booking->advance_payment = $booking->advance_payment + $validatedData['advance_payment'];
        $booking->save();

        return response()->json([
            'massage' => 'paid successfully'
        ],201);

        dd("payment ",$booking);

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
    public function destroy($bookingId)
    {
        DB::beginTransaction();
    
        try {
            $booking = RoomBooking::findOrFail($bookingId);
            $booking->update(['is_cancel' => true]);
            $booking->bill->update(['status' => 2]);
            
            $bookingRoom = BookingRoom::where('room_booking_id', $booking->id)->first();

            Room::where('id', $bookingRoom->room_id)->update(['status' => 1]);
            $bookingRoom->delete();
            
            DB::commit();
    
            return response()->json([
                'message' => 'Booking cancelled successfully.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
    
            return response()->json([
                'message' => 'Failed to cancel booking.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

}
