<?php

namespace App\Http\Controllers\FrontEnd;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ContactController extends Controller
{
    public function ContactIndex(){
        return Inertia::render('FrontEnd/Contact');
    }
}
