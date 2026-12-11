<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $query = Customer::query()->with('merchant');
        if ($request->filled('merchant_id')) {
            $query->where('merchant_id', $request->integer('merchant_id'));
        }

        return $query->latest()->paginate(20);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'merchant_id' => ['required', 'integer', 'exists:merchants,id'],
            'name' => ['required', 'string', 'max:255'],
        ]);

        return response()->json(Customer::create($data), 201);
    }

    public function show(Customer $customer)
    {
        return response()->json($customer->load('merchant'));
    }

    public function update(Request $request, Customer $customer)
    {
        $customer->update($request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
        ]));

        return response()->json($customer->fresh());
    }

    public function destroy(Customer $customer)
    {
        if ($customer->subscriptions()->exists() || $customer->usageEvents()->exists()) {
            return response()->json(['message' => 'A customer with billing history cannot be deleted.'], 409);
        }

        $customer->delete();
        return response()->noContent();
    }
}
