<?php

namespace App\Http\Controllers\FrontEnd;

use App\Models\Room;
use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\BookingRoom;
use App\Models\Service;
use Carbon\Carbon;

class RoomController extends Controller
{
   public function index(){
        $rooms = Room::all();
        return Inertia::render('FrontEnd/Rooms',['rooms' => $rooms]);     
   }
   
   public function roomIndex(Request $request ,$id){

         $room = Room::findOrFail($id);
         $services = Service::all();

         $similarRooms = Room::where('room_type', $room->room_type)
               ->where('id', '!=', $room->id)
               ->take(3)
               ->get();

         return Inertia::render('FrontEnd/Room',[
            'rooms'=> $room, 
            'services'=> $services, 
            'similarRooms' => $similarRooms
      ]);

   }

   public function getUnavailableDates($roomId){
      $unavailableDates = [];
      $room = Room::findOrFail($roomId);

      if ($room->status == 0) {
            return response()->json([
                  'error' => 'Room is inactive'
            ], 403);
      }

      $bookings = BookingRoom::where('room_id', $room->id)->get();
      foreach ($bookings as $booking) {
            $checkIn = Carbon::parse($booking->check_in_date_and_time)->startOfDay();
            $checkOut = Carbon::parse($booking->check_out_date_and_time)->startOfDay();

            while ($checkIn->lte($checkOut)) {
                  $date = $checkIn->format('Y-m-d');
                  $unavailableDates[$date] = true;
                  $checkIn->addDay();
            }
      }

      return response()->json([
      'unavailable_dates' => array_keys($unavailableDates),
      ]);
   }

      public function roomsAvailability(Request $request){
            
            $request->validate([
                  'checkInDate' => ['required', 'date', 'after_or_equal:today'],
                  'checkOutDate' => ['required', 'date', 'after_or_equal:checkInDate'],
                  'page' => ['nullable', 'string'],
            ]);

            $checkIn = Carbon::parse($request->input('checkInDate'))->startOfDay();
            $checkOut = Carbon::parse($request->input('checkOutDate'))->endOfDay();

            $days = $checkIn->diffInDays($checkOut) + 1;

            $allRooms = Room::all();
            $rooms = Room::where('status', 1)
                  ->whereDoesntHave('bookings', function ($query) use ($checkIn, $checkOut) {
                  $query->where('check_in_date_and_time', '<', $checkOut)
                        ->where('check_out_date_and_time', '>', $checkIn);
                  })
                  ->get();
            $services = Service::all();

            if ($request->input('page') === 'welcome') {
                  return Inertia::render('FrontEnd/Booking', [
                        'available_rooms_ids' => $rooms->pluck('id'),
                        'rooms' => $allRooms,
                        'days_count' => $days,
                        'services' => $services,
                        'checkIn' => $request->checkInDate,
                        'checkOut' => $request->checkOutDate,
                  ]);
            }

            return response()->json([
                  'available_rooms_ids' => $rooms->pluck('id'),
                  'rooms' => $allRooms,
                  'days_count' => $days,
                  'services' => $services,
                  'checkIn' => $request->checkInDate,
                  'checkOut' => $request->checkOutDate,
            ]);
      }

      public function roomAvailable(Request $request){
            $request->validate([
                  'check_in' => ['required', 'date', 'after_or_equal:today'],
                  'check_out' => ['required', 'date', 'after_or_equal:checkInDate'],
                  'room_id' => 'required|integer|exists:rooms,id',
            ]);

            $checkIn = Carbon::parse($request->check_in)->startOfDay();
            $checkOut = Carbon::parse($request->check_out)->endOfDay();

            $days = $checkIn->diffInDays($checkOut) + 1;

            $isAvailable  = Room::where('status', 1)->where('id',$request->room_id)
                  ->whereDoesntHave('bookings', function ($query) use ($checkIn, $checkOut) {
                  $query->where('check_in_date_and_time', '<', $checkOut)
                        ->where('check_out_date_and_time', '>', $checkIn);
                  })
                  ->get();
            if (!$isAvailable) {
                  return response()->json([
                        'error' => 'Room is not available for the selected dates.',
                  ], 404);
            }
            return response()->json([
                  'days_count' => $days,
                  'available' => true,
            ],201);
      }
}
