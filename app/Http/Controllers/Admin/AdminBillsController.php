<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bill;
use App\Models\Customer;
use App\Models\ExtraCharge;
use App\Models\ExtraOrder;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdminBillsController extends Controller
{
    public function bills(){
        return Inertia::render('Admin/Payment/Bills');
    }

    public function searchCustomerBills(Request $request){
        $request->validate([
            'customer_id' => 'required|exists:customers,id',
        ]);

        $unpaidBills = Bill::with('customer')->where('customer_id',$request->customer_id)->where('status',0)->get();

        return response()->json([
                    'bills' => $unpaidBills,
                ],201);
    }

    public function searchCustomerBillDetails(Request $request)
    {
        $request->validate([
            'bill_id' => 'required|exists:bills,id',
            'customer_id' => 'required|exists:customers,id',
        ]);
        
        $bill = Bill::with(['extraOrders.serveItem', 'extraCharges','extraService.service'])->findOrFail($request->bill_id);
        $customer = Customer::find($request->customer_id);

        if($bill->booking_id){
            $type = 'Package';

            return response()->json([
                'package' => $bill->booking->package,
                'customer' => $customer,
                'bill' => $bill,
                'booking' => $bill->booking,
                'type' => $type,
            ], 201); 
        }

        if($bill->room_booking_id){
            $type = 'Room';
            $roomBooking = $bill->roomBooking;
            $room = $bill->roomBooking->room;

            return response()->json([
                'type' => 'Room',
                'customer' => $customer,
                'roomBooking' => $roomBooking,
                'room' => $room,
                'bill' => $bill,
            ]);
        }
    }

}

