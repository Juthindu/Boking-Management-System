<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\FrontEnd\FqaController;
use App\Http\Controllers\FrontEnd\RoomController;
use App\Http\Controllers\FrontEnd\AboutController;
use App\Http\Controllers\FrontEnd\BookingController;
use App\Http\Controllers\FrontEnd\ContactController;
use App\Http\Controllers\FrontEnd\GalleryController;
use App\Http\Controllers\FrontEnd\ServicesController;
use App\Http\Controllers\FrontEnd\ConditionController;
use App\Http\Controllers\FrontEnd\CustomerController;
use App\Http\Controllers\FrontEnd\PackageController;


/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Route::get(
//     '/',
//     function () {
//         dd('hello');
//         return Inertia::render('Welcome', [
//             'canLogin' => Route::has('login'),
//             'canRegister' => Route::has('register'),
//             'laravelVersion' => Application::VERSION,
//             'phpVersion' => PHP_VERSION,
//         ]);
//     }
// )->name('index');

// Route::get('/', [AdminAuthController::class, 'login'])->name('index');

// Route::get('/dashboard', function () {
//     return Inertia::render('Dashboard');
// })->middleware(['auth', 'verified'])->name('dashboard');

//Home
Route::get('/',[PackageController::class,'index'])->name('home.page');

Route::get('/dashboard', function () {
    return redirect()->back();
});
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/admin/dashboard', [AdminController::class, 'index'])->name('admin.dashboard');
Route::get('/admin/roll', [RoleController::class, 'roll'])->name('admin.roll');
Route::get('/admin/permission', [PermissionController::class, 'permission'])->name('admin.permission');

//services
Route::get('/services', [ServicesController::class, 'index'])->name('services');

//room
Route::get('/all-rooms', [RoomController::class, 'index'])->name('rooms');
Route::get('/room/{id?}', [RoomController::class, 'roomIndex'])->name('room');
Route::get('/rooms-availability', [RoomController::class, 'roomsAvailability'])->name('rooms.availability');
Route::get('/room-unavailable-dates/{roomId}', [RoomController::class, 'getUnavailableDates']);
Route::post('/check-room-availability', [RoomController::class, 'roomAvailable']);

//booking
Route::get('/booking', [BookingController::class, 'index'])->name('frontend.booking');
Route::post('/rooms/booking', [BookingController::class, 'roomsBooking'])->name('rooms.booking.submit');
Route::post('/package/booking', [BookingController::class, 'packageBooking']);
Route::post('/book-room', [BookingController::class, 'roomBooking']);

// package
Route::get('/check-availability', [PackageController::class, 'checkAvailability'])->name('check.availability');
Route::get('/rooms-unavailable-dates/{packageId}', [PackageController::class, 'getUnavailableDates']);

// customer 
Route::get('/customer-by-nic', [CustomerController::class, 'getByNIC']);

// gallery
Route::get('/Gallery', [GalleryController::class, 'GalleryIndex'])->name('gallery');

// About
Route::get('/About' , [AboutController::class, 'AboutIndex'])->name('about');

// Contact
Route::get('/contact' ,[ContactController::class, 'ContactIndex'])->name('contact');

// Term&Condition
Route::get('/Term&Condition' ,[ConditionController::class, 'ConditionIndex'])->name('condition');

// F&qa
Route::get('/F&QA', [FqaController::class,'IndexFqa'])->name('f&qa');




require __DIR__ . '/auth.php';
