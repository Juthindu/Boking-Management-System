<?php
namespace App\Http\Controllers\FrontEnd;

use Inertia\Inertia;
use App\Models\Package;
use App\Http\Controllers\Controller;
use App\Models\BookingRoom;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    public function index(){
        $packages = Package::with('rooms')->get()->unique('name')->values();
        return Inertia::render('FrontEnd/Welcome',['packages'=> $packages]);      
          
    }

    public function ShawPackagesByName($name){
        $packages = Package::where('name',$name)->get();
        return Inertia::render('FrontEnd/Booking',['packages'=> $packages]);     
    }

    public function checkAvailability(Request $request)
    {
        $date = $request->get('date');
        $allPackages = Package::with('packageRooms.room')->get();

        $availablePackages = $allPackages->filter(function ($package) use ($date) {
            $checkIn = Carbon::parse($date . ' ' . $package->check_in_time);
            $checkOut = Carbon::parse($date . ' ' . $package->check_out_time);

            if ($checkOut->lessThanOrEqualTo($checkIn)) {
                $checkOut->addDay();
            }

            foreach ($package->packageRooms as $packageRoom) {
                $room = $packageRoom->room;

                if (!$room || $room->status !== 1) {
                    return false;
                }

                $hasOverlap = BookingRoom::where('room_id', $room->id)
                    ->where(function ($query) use ($checkIn, $checkOut) {
                        $query->where('check_in_date_and_time', '<', $checkOut)
                            ->where('check_out_date_and_time', '>', $checkIn);
                    })
                    ->exists();

                if ($hasOverlap) {
                    return false;
                }
            }

            return true;
        });

        return response()->json([
            'available_package_ids' => $availablePackages->pluck('id'),
            'packages' => $availablePackages->values(),
        ]);
    }

    public function getUnavailableDates($packageId){
        
        $package = Package::with('packageRooms.room')->findOrFail($packageId);
        $unavailableDates = [];
        foreach ($package->packageRooms as $packageRoom) {
            if (!$packageRoom->room || $packageRoom->room->status == 0) {
                    continue;
                }

            $bookings = BookingRoom::where('room_id', $packageRoom->room_id)->get();

            foreach ($bookings as $booking) {
                $checkIn = Carbon::parse($booking->check_in_date_and_time)->startOfDay();
                $checkOut = Carbon::parse($booking->check_out_date_and_time)->startOfDay();

                while ($checkIn->lt($checkOut)) {
                    $date = $checkIn->format('Y-m-d');
                    $unavailableDates[$date] = true;
                    $checkIn->addDay();
                }
            }
        }

        return response()->json([
            'unavailable_dates' => array_keys($unavailableDates),
        ]);
    }

}

