<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware('auth:sanctum')->get('/user-permissions', function (Request $request) {
    return response()->json([
        'roles' => Auth::user()->getRoleNames(), // Get user roles
        'permissions' => Auth::user()->getAllPermissions()->pluck('name') // Get all permissions
    ]);
});

Route::get('/upload-status/{uploadKey}', function ($uploadKey) {
    $status = Cache::get($uploadKey, 'unknown');
    return response()->json(['status' => $status]);
});
