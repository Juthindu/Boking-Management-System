<?php

namespace App\Http\Controllers\FrontEnd;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Booking;
use App\Models\BookingRoom;
use App\Models\Customer;
use App\Models\ExtraService;
use App\Models\Package;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BookingController extends Controller
{
    public function index(){
        $allRooms = Room::get();
        return Inertia::render('FrontEnd/Booking', [
            'rooms' => $allRooms,
            'available_rooms_ids' => [],
            'checkIn' => null,
            'checkOut' => null,
            'days_count' => 0
        ]);
   
    }

    public function roomsBooking(Request $request){

        $validatedData = $request->validate([
            'rooms' => 'required|array',
            'rooms.*.id' => 'required|integer|exists:rooms,id',
            'rooms.*.package' => 'required|string|in:Single,Normal',
            'rooms.*.price' => 'required|numeric',
            'rooms.*.needs_service' => 'required|boolean',
            'services.*.id' => 'required|integer|exists:services,id',
            'checkIn' => ['required', 'date'],
            'checkOut' => ['required', 'date', 'after_or_equal:checkInDate'],
            'total' => 'required|numeric',
            'customer.nic' => 'required|string',
            'customer.first_name' => 'required|string|max:255',
            'customer.last_name' => 'required|string|max:255',
            'customer.email' => 'required|email',
            'customer.phone_number' => 'required|string',
            'customer.address' => 'required|string',
        ]);

        DB::beginTransaction();

        $checkIn = Carbon::parse($request->checkIn)->startOfDay();
        $checkOut = Carbon::parse($request->checkOut)->endOfDay();
        
        try {

            $customerData = $validatedData['customer'];

            $customer = Customer::firstOrCreate(
                ['nic' => $customerData['nic']],
                [
                    'first_name'   => $customerData['first_name'],
                    'last_name'    => $customerData['last_name'],
                    'email'        => $customerData['email'],
                    'phone_number' => $customerData['phone_number'],
                    'address'      => $customerData['address'],
                ]);
                
            $customer->booking = 1 + $customer->booking ;
            $customer->save();

            foreach ($request->rooms as $roomData) {
                $room = Room::findOrFail($roomData['id']);
                
                $needsService = $roomData['needs_service'];

                $available = Room::where('status', 1)->where('id',$room->id)
                    ->whereDoesntHave('bookings', function ($query) use ($checkIn, $checkOut) {
                    $query->where('check_in_date_and_time', '<', $checkOut)
                            ->where('check_out_date_and_time', '>', $checkIn);
                    })
                    ->exists();

                if (!$available) {
                    return response()->json([
                        'message' => "Room ID {$room->id} is not available for the selected dates."
                    ], 422);
                }

                $booking = RoomBooking::create([
                        'customer_id' => $customer->id,
                        'room_id' => $room->id,
                        'type' => $roomData['package'],
                        'check_in_date_and_time' => $checkIn,
                        'check_out_date_and_time' => $checkOut,
                        'price' => $roomData['price'],
                        'advance_payment' => 0,
                        'is_cancel' => false,
                    ]);

                $bill = Bill::create([
                    'customer_id'=> $customer->id,
                    'room_booking_id' => $booking->id,
                ]);
                
                

                if ($needsService) {
                    
                    foreach ($request->services as $s) {
                        $service = Service::findOrFail($s['id']);
                        ExtraService::create([
                            'service_id' => $service->id,
                            'bill_id' => $bill->id,
                            'price' => $service->price
                        ]);
                    }
                }

                $roomToUpdate = Room::find($room->id);

                if ($roomToUpdate->status == 1) {

                    BookingRoom::create([
                        'room_id' => $roomToUpdate->id,
                        'room_booking_id' => $booking->id,
                        'check_in_date_and_time' => $checkIn,
                        'check_out_date_and_time' => $checkOut,
                    ]);

                }else{
                    DB::rollBack();
                    return response()->json(['message' => 'Room is not available'], 400);
                }

                Db::commit();
                return response()->json([
                        'message' => 'Booking success',
                ], 201);
            }

        }catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Booking failed',
                'error'   => $e->getMessage()
            ], 500);
        }
    
    }

    public function packageBooking(Request $request){
        $validatedData = $request->validate([
            'first_name'   => 'required|string|max:255',
            'last_name'    => 'required|string|max:255',
            'email'        => 'required|email|max:255',
            'phone_number' => 'required|string|max:50',
            'address'      => 'required|string|max:500',
            'nic'          => 'required|string|max:20',
            'package_id'   => 'required|exists:packages,id',
            'date'         => 'required|date',
        ]);

        $package = Package::with('packageRooms.room')->findOrFail($validatedData['package_id']);

        $checkIn = Carbon::parse($validatedData['date'] . ' ' . $package->check_in_time);
        $checkOut = Carbon::parse($validatedData['date'] . ' ' . $package->check_out_time);

        if ($checkOut->lessThanOrEqualTo($checkIn)) {
            $checkOut->addDay();
        }

        foreach ($package->packageRooms as $packageRoom) {
            $room = $packageRoom->room;

            if (!$room || $room->status !== 1) {
                return response()->json(['message' => 'One or more rooms in the package are not available'], 400);
            }

            $hasOverlap = BookingRoom::where('room_id', $room->id)
                ->where(function ($query) use ($checkIn, $checkOut) {
                    $query->where('check_in_date_and_time', '<', $checkOut)
                        ->where('check_out_date_and_time', '>', $checkIn);
                })
                ->exists();

            if ($hasOverlap) {
                return response()->json(['message' => 'One or more rooms in the package are already booked for the selected dates'], 400);
            }
        }

        DB::beginTransaction();

        try {
            $customer = Customer::firstOrCreate(
                ['nic' => $validatedData['nic']],
                [
                    'first_name'   => $validatedData['first_name'],
                    'last_name'    => $validatedData['last_name'],
                    'email'        => $validatedData['email'],
                    'phone_number' => $validatedData['phone_number'],
                    'address'      => $validatedData['address'],
                ]
            );

            $customer->booking = 1 + $customer->booking ;
            $customer->save();
            
            $package = Package::with('packageRooms')->findOrFail($validatedData['package_id']);

            $checkIn = Carbon::parse($validatedData['date'] . ' ' . $package->check_in_time);
            $checkOut = Carbon::parse($validatedData['date'] . ' ' . $package->check_out_time);

            if ($checkOut->lessThanOrEqualTo($checkIn)) {
                $checkOut->addDay();
            }

            $booking = Booking::create([
                'customer_id'           => $customer->id,
                'package_id'            => $package->id,
                'check_in_date_and_time'=> $checkIn,
                'check_out_date_and_time'=> $checkOut,
                'price'                 => $package->price,
                'advance_payment'       => 0,
                'is_cancel'             => false,
            ]);

            Bill::create([
                'room_booking_id' => null,
                'customer_id' => $customer->id,
                'booking_id' => $booking->id,
            ]);

        
            foreach ($package->packageRooms as $packageRoom) {
                $room = Room::findOrFail($packageRoom->room_id);

                if ($room->status == 1) { 
                    BookingRoom::create([
                        'room_id'                => $room->id,
                        'booking_id'             => $booking->id,
                        'check_in_date_and_time' => $checkIn,
                        'check_out_date_and_time'=> $checkOut,
                    ]);
                } else {

                    DB::rollBack();
                    return response()->json(['message' => 'One or more rooms in the package are not available'], 400);
                }
            }

            DB::commit();

            return response()->json([
                'message'    => 'Booking created successfully',
                'booking_id' => $booking->id,
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Booking failed',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function roomBooking(Request $request){
        $validatedData = $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'room_type' => 'required|string|in:Single,Normal',
            'total_room_price' => 'required|numeric',
            'extra_services' => 'array',
            'extra_services.*' => 'required|integer|exists:services,id',
            'check_in' => 'required|date',
            'check_out' => 'required|date|after_or_equal:check_in',
            'grand_total' => 'required|numeric',
            'customer.nic' => 'required|string',
            'customer.first_name' => 'required|string|max:255',
            'customer.last_name' => 'required|string|max:255',
            'customer.email' => 'required|email',
            'customer.phone_number' => 'required|string',
            'customer.address' => 'required|string',
        ]);

        DB::beginTransaction();

        $checkIn = Carbon::parse($request->check_in)->startOfDay();
        $checkOut = Carbon::parse($request->check_out)->endOfDay();

        try {

            $customerData = $validatedData['customer'];

            $customer = Customer::firstOrCreate(
                ['nic' => $customerData['nic']],
                [
                    'first_name'   => $customerData['first_name'],
                    'last_name'    => $customerData['last_name'],
                    'email'        => $customerData['email'],
                    'phone_number' => $customerData['phone_number'],
                    'address'      => $customerData['address'],
                ]);
                
            $customer->booking = 1 + $customer->booking ;
            $customer->save();

            $room = Room::findOrFail($validatedData['room_id']);

            $available = Room::where('status', 1)->where('id',$room->id)
                ->whereDoesntHave('bookings', function ($query) use ($checkIn, $checkOut) {
                $query->where('check_in_date_and_time', '<', $checkOut)
                        ->where('check_out_date_and_time', '>', $checkIn);
                })
                ->exists();

            if (!$available) {
                return response()->json([
                    'message' => "Room ID {$room->id} is not available for the selected dates."
                ], 422);
            }

            $booking = RoomBooking::create([
                    'customer_id' => $customer->id,
                    'room_id' => $room->id,
                    'type' => $validatedData['room_type'],
                    'check_in_date_and_time' => $checkIn,
                    'check_out_date_and_time' => $checkOut,
                    'price' => $validatedData['total_room_price'],
                    'advance_payment' => 0,
                    'is_cancel' => false,
                ]);

            $bill = Bill::create([
                'customer_id'=> $customer->id,
                'room_booking_id' => $booking->id,
            ],201);
                
            foreach ($request->extra_services as $serviceId) {
                
                $service = Service::findOrFail($serviceId);
                ExtraService::create([
                    'service_id' => $service->id,
                    'bill_id' => $bill->id,
                    'price' => $service->price
                ]);
            }

            $roomToUpdate = Room::find($room->id);

            if ($roomToUpdate->status == 1) {

               $a = BookingRoom::create([
                    'room_id' => $roomToUpdate->id,
                    'room_booking_id' => $booking->id,
                    'check_in_date_and_time' => $checkIn,
                    'check_out_date_and_time' => $checkOut,
                ]);

            }else{
                DB::rollBack();
                return response()->json(['message' => 'Room is not available'], 400);
            }

            Db::commit();
            return response()->json([
                    'message' => 'Booking success',
            ], 201);


        }catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Booking failed',
                'error'   => $e->getMessage()
            ], 500);
        }
    
    }
}
