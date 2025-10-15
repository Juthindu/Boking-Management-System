<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Booking;
use App\Models\BookingRoom;
use App\Models\MonthlyRecord;
use App\Models\Package;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AdminBookingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function bookingView(){
        return Inertia::render('Admin/Booking/ViewPackageBooking');
    }

    public function bookingPackage(){
        return Inertia::render('Admin/Booking/BookingPackage');
    }

    public function bookingRoom(){
        return Inertia::render('Admin/Booking/BookingRoom');
    }

    public function index()
    {
        $booking = Booking::with(['customer', 'package.rooms'])->orderBy('created_at', 'desc')->get();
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
            'package_id' => 'required|exists:packages,id',
            'check_in_date_and_time' => 'required|date',
            'check_out_date_and_time' => 'required|date|after:check_in_date_and_time',
            'price' => 'required|numeric|min:0',
            'advance_payment' => 'nullable|numeric|min:0',
        ]);
    
        DB::beginTransaction();

        $package = Package::findOrFail($validatedData['package_id']);
        $customer = Package::findOrFail($validatedData['customer_id']);
        $booking = Booking::create($validatedData);

        Bill::create([
            'room_booking_id' => null,
            'customer_id' => $customer->id,
            'booking_id' => $booking->id,
        ]);

        $month = Carbon::now()->format('Y-m');
        $monthlyRecord = MonthlyRecord::firstOrCreate(['month' => $month], ['monthly_package_advance_sum' => 0]);
        $monthlyRecord->increment('monthly_package_advance_sum', $validatedData['advance_payment']);

        foreach ($package->packageRooms as $room) {
            $roomToUpdate = Room::find($room->room_id);
            if ($roomToUpdate->status == 1) {
                BookingRoom::create([
                    'room_id' => $room->room_id,
                    'booking_id' => $booking->id,
                    'check_in_date_and_time' => $validatedData['check_in_date_and_time'],
                    'check_out_date_and_time' => $validatedData['check_out_date_and_time'],
                ]);

            }else{
                return response()->json(['message' => 'Rooms in the package are not available'], 400);
            }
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

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        // $booking = Booking::findOrFail($id);
        // return Inertia::render('Admin/Booking/CreateBooking', [
        //     'booking' => $booking
        // ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function advancePayment(Request $request)
    {
        $validatedData =$request->validate([
            'advance_payment' => 'required|integer',
            'booking_id' => 'required|exists:bookings,id'
        ]);

        DB::beginTransaction();

        $booking = Booking::findOrFail($validatedData['booking_id']) ;
        $totalAdvance = $booking->advance_payment + $validatedData['advance_payment'];

        $month = Carbon::now()->format('Y-m');
        $monthlyRecord = MonthlyRecord::firstOrCreate(['month' => $month], ['monthly_package_advance_sum' => 0]);
        $monthlyRecord->increment('monthly_package_advance_sum', $validatedData['advance_payment']);

        if($totalAdvance >$booking->price){
            return response()->json([
                'error' => 'Advance payment exceeds total booking amount'
            ],401);
        }
        $booking->advance_payment = $booking->advance_payment + $validatedData['advance_payment'];
        $booking->save();

        DB::commit();
        return response()->json([
            'massage' => 'paid successfully'
        ],201);
    }
    

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($bookingId)
    {
        DB::beginTransaction();
    
        try {
            $booking = Booking::findOrFail($bookingId);
            $booking->bill->update(['status' => 2]);
    
            $booking->update(['is_cancel' => true]);
    
            $bookingRooms = BookingRoom::where('booking_id', $booking->id)->get();
    
            foreach ($bookingRooms as $bookingRoom) {
                Room::where('id', $bookingRoom->room_id)->update(['status' => 1]);
                $bookingRoom->delete();
            }
    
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
    
    

    public function roomsReport(){
        $bookings = Booking::with(['customer', 'package', 'room'])->get();
        return view('booking-report', compact('bookings'));
    }
}
