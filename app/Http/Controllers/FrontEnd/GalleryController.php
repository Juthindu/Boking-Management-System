<?php

namespace App\Http\Controllers\FrontEnd;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class GalleryController extends Controller
{
    public function GalleryIndex(){
        return Inertia::render('FrontEnd/Gallery');
    }
}

