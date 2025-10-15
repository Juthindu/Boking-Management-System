<?php

namespace App\Http\Controllers\FrontEnd;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class FqaController extends Controller{

    public function IndexFqa() {
        return Inertia::render("FrontEnd/Fqa");
    }
}
