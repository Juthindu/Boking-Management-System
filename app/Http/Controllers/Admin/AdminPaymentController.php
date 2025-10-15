<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\MonthlyRecord;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class AdminPaymentController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function paymentView(){
        return Inertia::render('Admin/Payment/PaymentView');
    }

    public function index()
    {
        $bills = Payment::with(['bill', 'bill.customer'])->get();
        return response()->json($bills);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function newPayment(Request $request)
    {
        $request->validate([
            'bill_id' => 'required|exists:bills,id',
            'due_amount' => 'required',
            'given_amount' => 'required',
        ]);

        $bill = Bill::with(['extraOrders.serveItem', 'extraCharges','extraService.service'])->findOrFail($request->bill_id);

        $totalExtraOrders = $bill->extraOrders->sum('price');
        $totalExtraCharges = $bill->extraCharges->sum('price');
        $totalExtraService = $bill->extraService->sum('price');

        $totalExtra = $totalExtraOrders + $totalExtraCharges + $totalExtraService;

        DB::beginTransaction();

        if($bill->booking_id){
            $type = 'Package';
            $booking = $bill->booking;
            $package = $bill->booking->package;

            $allPayment = $booking->price + $totalExtra;

            $month = Carbon::now()->format('Y-m');
            $monthlyRecord = MonthlyRecord::firstOrCreate(['month' => $month], ['monthly_package_sum' => 0]);
            $monthlyRecord->increment('monthly_package_sum', $booking->price);

            // $package1 = $bill->booking->package()->with('packageRooms.room')->first();

            // if ($package1) {
            //     foreach ($package->packageRooms as $packageRoom) {
            //         $room = $packageRoom->room;
            //         if ($room) {
            //             $room->status = 1;
            //             $room->save();
            //         }
            //     }
            // }
        }
        if($bill->room_booking_id){
            $type = 'Room';
            $booking = $bill->roomBooking;
            $package = $bill->roomBooking->room;

            $allPayment = $booking->price + $totalExtra;

            $month = Carbon::now()->format('Y-m');
            $monthlyRecord = MonthlyRecord::firstOrCreate(['month' => $month], ['monthly_room_sum' => 0]);
            $monthlyRecord->increment('monthly_room_sum',$booking->price);

            // $room =$bill->roomBooking->room;
            // if ($room) {
            //     $room->status = 1;
            //     $room->save();
            // }

        }

        $month = Carbon::now()->format('Y-m');
        $monthlyRecord = MonthlyRecord::firstOrCreate(['month' => $month], ['all_payment' => 0]);
        $monthlyRecord->increment('all_payment',$allPayment);

        $advance_payment = $booking->advance_payment;
        $room_or_package_price = $booking->price;

        $total_bill = $room_or_package_price + $totalExtra;

        if($total_bill <= ($advance_payment + $request->given_amount)){
            
            $payment = Payment::create([
                'bill_id' => $bill->id,
                'total_balance' => $total_bill,
                'paid_amount' => $total_bill,
                'advance' => $advance_payment,
            ]);

            $bill->total_amount = $total_bill;
            $bill->status = 1;
            $bill->save();

            DB::commit();

            return response()->json([
                'type' => $type,
                'customer' => $bill->customer,
                'package' => $package,
                'bill' => $bill,
                'payment' => $payment,
            ], 201); 

        }else{
            DB::rollBack();
            return response()->json([
                'message' => 'Please refresh the page and try again.'
            ], 422);
        }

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
        $payment = Payment::with('bill.extraOrders.serveItem', 'bill.extraCharges', 'bill.customer', 'bill.booking.package', 'bill.roomBooking.room')->findOrFail($id);
        $bill = $payment->bill;

        $type = null;
        $packageData = null;

        if ($bill->booking_id) {
            $type = 'Package';
            $packageData = $bill->booking->package;
        }

        if ($bill->room_booking_id) {
            $type = 'Room';
            $packageData = $bill->roomBooking->room;
        }

        return Inertia::render('Admin/Payment/PaymentView', [
            'payment' => $payment,
            'customer' => $bill->customer,
            'packageData' => $packageData,
            'extraOrders' => $bill->extraOrders,
            'extraCharges' => $bill->extraCharges,
            'type' => $type
        ]);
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
