<?php

namespace App\Http\Controllers\Admin;

use Inertia\Inertia;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\Customer;

class AdminCustomerController extends Controller
{
    /**
     * Display a listing of the resource.
     */

    public function customerView(){
        return Inertia::render('Admin/Customer/ViewCustomer');
    }

    public function customerCreate(){
        return Inertia::render('Admin/Customer/CreateCustomer');
    }

    public function index()
    {
        $customers = Customer::get();
        return response()->json($customers);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone_number' => 'required',
            'address' => 'required|string|max:255',
            'email' => 'required|email|unique:customers,email',
            'nic' => 'required|string|unique:customers,nic',
        ]);
    
        $customer = Customer::create($validatedData);
    
        return response()->json(['message' => 'Customer created successfully!'], 201);
    }
    

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $customer = Customer::findOrFail($id);
        return Inertia::render('Admin/Customer/CreateCustomer', [
            'customer' => $customer
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $customer = Customer::findOrFail($id);
    
        $validatedData = $request->validate([
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'phone_number' => 'required',
            'address' => 'required|string|max:255',
            'email' => 'required|email|unique:customers,email,' . $id,
            'nic' => 'required|string|unique:customers,nic,' . $id,
        ]);
    
        $customer->update($validatedData);
    
        return response()->json(['message' => 'Customer updated successfully!'], 200);
    }
    
    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }

    public function searchCustomer(Request $request){
        
        $customers = Customer::where('nic', 'like', '%' . $request->query('query') . '%')->get();
        return response()->json($customers);
    }

    public function customerReport(){
        $customers = Customer::get();
        return view('customers-report', compact('customers'));
    }
}
