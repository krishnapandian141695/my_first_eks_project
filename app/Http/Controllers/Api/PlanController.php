<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    public function index(Request $request)
    {
        $query = Plan::query()->with('merchant');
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
            'base_price_minor' => ['required', 'integer', 'min:0'],
            'billing_cycle' => ['required', 'in:monthly,yearly'],
            'included_units' => ['required', 'integer', 'min:0'],
            'overage_rate_minor' => ['required', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        return response()->json(Plan::create($data), 201);
    }

    public function show(Plan $plan)
    {
        return response()->json($plan->load('merchant'));
    }

    public function update(Request $request, Plan $plan)
    {
        $plan->update($request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'base_price_minor' => ['sometimes', 'required', 'integer', 'min:0'],
            'billing_cycle' => ['sometimes', 'required', 'in:monthly,yearly'],
            'included_units' => ['sometimes', 'required', 'integer', 'min:0'],
            'overage_rate_minor' => ['sometimes', 'required', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ]));

        return response()->json($plan->fresh());
    }

    public function destroy(Plan $plan)
    {
        if ($plan->subscriptions()->exists()) {
            return response()->json(['message' => 'A plan with subscriptions cannot be deleted. Deactivate it instead.'], 409);
        }

        $plan->delete();
        return response()->noContent();
    }
}
