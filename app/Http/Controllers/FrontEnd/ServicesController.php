<?php

namespace App\Http\Controllers\FrontEnd;

use Inertia\Inertia;
use App\Models\Package;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ServicesController extends Controller
{
    public function index(){
        $packages = Package::with('packageRooms.room')->get();
        $groupedPackages = $packages->groupBy('name')->values();
        return Inertia::render('FrontEnd/Services', ['packages' => $groupedPackages]);
    }   
}
