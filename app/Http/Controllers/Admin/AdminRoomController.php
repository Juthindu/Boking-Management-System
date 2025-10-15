<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdminRoomController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function roomCreate(){
        return Inertia::render('Admin/Room/CreateRoom');
    }

    public function roomsView()
    {
        return Inertia::render('Admin/Room/ViewRoom');
    }

    public function index(){
        $rooms = Room::get();
        return response()->json($rooms);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function activeRooms(){
        $rooms = Room::where('status',1)->get();
        return response()->json($rooms);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request){
        $validatedData = $request->validate([
            'room_number' => 'required|string|max:255|unique:rooms,room_number',
            'room_name' => 'required|string',
            'room_type' => 'required|string|in:AC,Non-AC',
            'room_size' => 'required|string',
            'single_price' => 'required|numeric|min:0', 
            'normal_price' => 'required|numeric|min:0', 
            'description' => 'nullable',
            'bedCount' => 'required|string',
            'guest' => 'required|integer|min:1',
            'bedCategory' => 'required|string',
            'image2' => 'nullable|image|max:10240',
            'image3' => 'nullable|image|max:10240',
            'image1' => 'nullable|image|max:10240',
            'image4' => 'nullable|image|max:10240',
        ]);

        DB::beginTransaction();

        if ($request->hasFile('image1')) {
            $imagePath = $request->file('image1')->store('rooms/images', 'public');
            $validatedData['image1'] = $imagePath;
        }
        if ($request->hasFile('image2')) {
            $imagePath = $request->file('image2')->store('rooms/images', 'public');
            $validatedData['image2'] = $imagePath;
        }
        if ($request->hasFile('image3')) {
            $imagePath = $request->file('image3')->store('rooms/images', 'public');
            $validatedData['image3'] = $imagePath;
        }
        if ($request->hasFile('image4')) {
            $imagePath = $request->file('image4')->store('rooms/images', 'public');
            $validatedData['image4'] = $imagePath;
        }
    
        Room::create([
            'room_number' => $validatedData['room_number'],
            'room_name' => $validatedData['room_name'],
            'room_type' => $validatedData['room_type'],
            'room_size' => $validatedData['room_size'],
            'description' => $validatedData['description'],
            'single_price' => $validatedData['single_price'],
            'normal_price' => $validatedData['normal_price'],
            'bedCount'=> $validatedData['bedCount'],
            'guest'=> $validatedData['guest'],
            'bedCategory'=> $validatedData['bedCategory'],
            'image1' => $validatedData['image1'],
            'image2' => $validatedData['image2'],
            'image3' => $validatedData['image3'],
            'image4' => $validatedData['image4'],
        ]);
        DB::commit();
    
        return response()->json(['message' => 'Room created successfully!'], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Room $room){
        return response()->json([
            'room' => $room,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id){
        $room = Room::findOrFail($id);
        return Inertia::render('Admin/Room/EditRoom', [
            'room' => $room,
        ]);
    }
    
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id){
        $validatedData = $request->validate([
            'room_number' => 'required|string|max:255',
            'room_name' => 'required|string',
            'room_type' => 'required|string',
            'room_size' => 'required|string',
            'single_price' => 'required|numeric|min:0', 
            'normal_price' => 'required|numeric|min:0', 
            'description' => 'nullable|string',
            'bedCount'=> 'required|string',
            'guest' => 'required|integer|min:1',
            'bedCategory'=> 'required|string',
            'status' => 'required|in:0,1,2',
        ]);

        $room = Room::findOrFail($id);
        $room->update([
            'room_number' => $validatedData['room_number'],
            'room_name' => $validatedData['room_name'],
            'room_type' => $validatedData['room_type'],
            'room_size' => $validatedData['room_size'],
            'single_price' => $validatedData['single_price'],
            'normal_price' => $validatedData['normal_price'],
            'description' => $validatedData['description'],
            'bedCount'=> $validatedData['bedCount'],
            'guest'=> $validatedData['guest'],
            'bedCategory'=> $validatedData['bedCategory'],
            'status' => $validatedData['status'],
        ]);

        return response()->json(['message' => 'Room updated successfully!'], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id){
        $room = Room::findOrFail($id);
        
        if ($room->status == 0) {
            $room->delete();
            return response()->json(['message' => 'Room deleted successfully.'], 200);
        }
        return response()->json(['message' => 'Room cannot be deleted because it is not inactive.'], 400);
    }

    public function roomsReport(){
        $rooms = Room::get();
        return view('rooms-report', compact('rooms'));
    }
    
    public function getAvailableRooms(Request $request){
        $request->validate([
           'check_in_date_and_time' => 'required|date',
           'check_out_date_and_time' => 'required|date|after:check_in_date_and_time', 
        ]);
       
        $checkIn = Carbon::parse($request->check_in_date_and_time);
        $checkOut = Carbon::parse($request->check_out_date_and_time);
    
        if ($checkOut->lessThanOrEqualTo($checkIn)) {
            $checkOut->addDay();
        }

        $minutes = $checkIn->diffInMinutes($checkOut);
        $numberOfDays = ceil($minutes / 1440);

        $rooms = Room::where('status', 1)
            ->whereDoesntHave('bookings', function ($query) use ($checkIn, $checkOut) {
                $query->where('check_in_date_and_time', '<', $checkOut)
                      ->where('check_out_date_and_time', '>', $checkIn);
            })
            ->get();
    
        return response()->json([
            'available_rooms_ids' => $rooms->pluck('id'),
            'available_rooms' => $rooms,
            'days_count' => $numberOfDays,
        ]);
    }

    public function searchRoom(Request $request){
        
        $rooms = Room::where('room_number', 'like', '%' . $request->query('query') . '%')->get();
        return response()->json($rooms);
    }
    
    public function roomImage(Request $request, $id){

        $room = Room::find($id);

         if (!$room) {
            return response()->json(['error' => 'Room not found'], 404);
        }
        $request->validate([
            'image' => 'required|image|max:10240',
            'field' => 'required|string|in:image1,image2,image3,image4',
        ]);

        $field = $request->input('field');
        $oldImagePath = $room->$field;

        if ($request->hasFile('image')) {
            if ($oldImagePath && Storage::disk('public')->exists($oldImagePath)) {
                Storage::disk('public')->delete($oldImagePath);
            }
    
            $newImagePath = $request->file('image')->store('rooms/images', 'public');
            $room->$field = $newImagePath;
            $room->save();
    
            return response()->json([
                'message' => 'Image updated successfully',
                'image' => asset("storage/{$newImagePath}"),
            ]);
        }
        return response()->json(['error' => 'No image uploaded'], 400);

    }
    

}
