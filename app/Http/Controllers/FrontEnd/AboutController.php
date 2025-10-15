<?php

namespace App\Http\Controllers\FrontEnd;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class AboutController extends Controller
{
    public function AboutIndex(){
        return Inertia::render('FrontEnd/About');
    }
}
