<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Inertia\Inertia;
use App\Models\Staff;
use App\Models\Course;
use App\Models\Booking;
use App\Models\Package;
use App\Models\Student;
use App\Models\Customer;
use App\Models\Lecturer;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Admin\AdminBookingController;

class AdminController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $todayNewBooking = Booking::whereDate('created_at',today())->count();
        $allCustomer = Customer::count();
        $rooms = Room::count();
        $allPackages = Package::count();
        $monthlyCounts = DB::table('bookings')
            ->selectRaw('MONTH(created_at) as month, COUNT(*) as count')
            ->whereYear('created_at', Carbon::now()->year)
            ->groupBy(DB::raw('MONTH(created_at)'))
            ->pluck('count', 'month'); 


        $chartData = array_fill(0, 12, 0); 

        foreach ($monthlyCounts as $month => $count) {
            $chartData[$month - 1] = $count;
        }

        if ($user != null) {
            $roll = $user->getRoleNames();
        } else {
            return redirect()->back();
        }
        if ($roll->contains('Super Admin') || $roll->contains('Admin') || $roll->contains('Course Register') || $roll->contains('Payment handle') || $roll->contains('Exam Administrator') || $roll->contains('Supper Staff')) {
            return Inertia::render('Admin/Dashboard', ['todayNewBooking' => $todayNewBooking, 'allCustomer' => $allCustomer, 'allRoom'=> $rooms, 'allPackage'=>$allPackages, 'chartData' => $chartData]);
        } else {
            return redirect()->back();
        }
    }
}
