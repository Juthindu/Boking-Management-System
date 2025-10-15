<?php

namespace App\Http\Controllers\FrontEnd;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class ConditionController extends Controller
{
    public function ConditionIndex(){
        return Inertia::render('FrontEnd/Condition');
    }
}
