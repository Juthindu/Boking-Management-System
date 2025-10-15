<?php

namespace App\Http\Controllers\Admin;

use Carbon\Carbon;
use App\Models\Room;
use Inertia\Inertia;
use App\Models\Booking;
use App\Models\Package;
use App\Models\BookingRoom;
use App\Models\PackageRoom;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;

class AdminPackageController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function bookingPackageCreate(){
        return Inertia::render('Admin/Package/CreatePackage');
    }

    public function packageView()
    {
        return Inertia::render('Admin/Package/ViewPackage');
    }

    public function index()
    {
        $packages = Package::get();
        return response()->json($packages);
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
            'name' => 'required|string|max:255',
            'package_type' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'check_in_time' => 'required|date_format:H:i',
            'check_out_time' => 'required|date_format:H:i',
            'image' => 'nullable|image|max:10240',
            'selectedRooms'=> 'required|array',
            'bed'=> 'required|int',
            'guest'=> 'required|int',

        ]);
    
        DB::beginTransaction();
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('package/images', 'public');
            $validatedData['image'] = $imagePath;
        }

        $package = Package::create($validatedData);

        foreach ($validatedData['selectedRooms'] as $roomId) {
            PackageRoom::create([
                'package_id' => $package->id,
                'room_id' => $roomId,
            ]);
        }
    DB::commit();
        return response()->json(['message' => 'Package created successfully!'], 201);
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
        $package = Package::with('packageRooms')->findOrFail($id);
        $roomIds = $package->packageRooms->pluck('room_id')->toArray();
    
        return Inertia::render('Admin/Package/EditPackage', [
            'package' => $package,
            'selectedRooms' => $roomIds,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $package = Package::findOrFail($id);

        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'package_type' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'check_in_time' => 'required',
            'check_out_time' => 'required',
            'selectedRooms'=> 'required|array',
            'bed'=> 'required',
            'guest'=> 'required',

        ]);
        DB::beginTransaction();
            $package->update($validatedData);
            $package->packageRooms()->delete();

            foreach ($validatedData['selectedRooms'] as $roomId) {
                PackageRoom::create([
                    'package_id' => $package->id,
                    'room_id' => $roomId,
                ]);
            }
        DB::commit();
    
        return response()->json(['message' => 'Package updated successfully!'], 200);
    }
    
    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $package = Package::findOrFail($id);
        $package->delete();
    
        return response()->json(['message' => 'Package deleted successfully!'], 200);
    }

    public function packagesReport(){
        $packages = Package::get();
        return view('packages-report', compact('packages'));
    }


    public function packageImage(Request $request, $id){

        $package = Package::find($id);

         if (!$package) {
            return response()->json(['error' => 'Package not found'], 404);
        }

        $request->validate([
            'image' => 'required|image|max:10240',
        ]);

        $imagePath = $package->image; 

        if ($request->hasFile('image')) {
            if ($package->image && Storage::disk('public')->exists($package->image)) {
                Storage::disk('public')->delete($package->image);
            }

            $imagePath = $request->file('image')->store('package/images', 'public');
            $package->update(['image' => $imagePath]);
        }
        return response()->json([
            'message' => 'Image updated successfully',
            'image' => asset("storage/{$imagePath}")
        ]);

    }
    
    public function availablePackages(Request $request)
    {
        $date = $request->get('date');
    
        $allPackages = Package::with('packageRooms')->get();
        // $allPackages = Package::with('packageRooms')->where('id',4)->get();
        // $allPackages = Package::with('packageRooms.room')->get();
        // $allPackages = Package::with([
        //     'packageRooms' => function ($query) {
        //         $query->whereHas('room', function ($q) {
        //             $q->where('status', '!=', 0);
        //         });
        //     },
        //     'packageRooms.room'
        // ])->get();
        
        // dd($allPackages);
    
        $availablePackages = $allPackages->filter(function ($package) use ($date) {
            $checkIn = Carbon::parse($date . ' ' . $package->check_in_time);
            $checkOut = Carbon::parse($date . ' ' . $package->check_out_time);
            
            if ($checkOut->lessThanOrEqualTo($checkIn)) {
                $checkOut->addDay();
            }

            // dd($package->packageRooms);
            foreach ($package->packageRooms as $room) {

            // dd($room->room->status);


                if (!$room || $room->room->status != 1) {
                    return false;
                }

                $hasOverlap = BookingRoom::where('room_id', $room->room_id)
                    ->where(function ($query) use ($checkIn, $checkOut) {
                        $query->where('check_in_date_and_time', '<', $checkOut)
                              ->where('check_out_date_and_time', '>', $checkIn);
                    })
                    ->exists();

                    $hasOverlap1 = BookingRoom::where('room_id', )
                    ->where(function ($query) use ($checkIn, $checkOut) {
                        $query->where('check_in_date_and_time', '<', $checkOut)
                              ->where('check_out_date_and_time', '>', $checkIn);
                    })
                    ->get();

            // dd($checkIn,$checkOut,$hasOverlap1);
            if ($hasOverlap) {
                // dd($hasOverlap,'kkkkkkkkkkkkkk');
                return false; 
            }
            // dd($hasOverlap,'bbbbbbbbbbbbbbbbbbb');
            }
    
            return true;
        });
    
        // dd($availablePackages);
        return response()->json([
            'available_package_ids' => $availablePackages->pluck('id'),
            'packages' => $availablePackages->values(),
        ]);
    }
    
    
}
