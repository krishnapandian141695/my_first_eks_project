<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Plan;
use App\Models\Subscription;
use Illuminate\Http\Request;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $query = Subscription::query()->with(['customer', 'plan']);
        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->integer('customer_id'));
        }

        return $query->latest('starts_at')->paginate(20);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'status' => ['sometimes', 'in:active,ended,cancelled'],
        ]);
        $this->ensureSameMerchant($data['customer_id'], $data['plan_id']);

        return response()->json(Subscription::create($data)->load(['customer', 'plan']), 201);
    }

    public function show(Subscription $subscription)
    {
        return response()->json($subscription->load(['customer', 'plan']));
    }

    public function update(Request $request, Subscription $subscription)
    {
        $data = $request->validate([
            'plan_id' => ['sometimes', 'required', 'integer', 'exists:plans,id'],
            'starts_at' => ['sometimes', 'required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'status' => ['sometimes', 'in:active,ended,cancelled'],
        ]);
        if (isset($data['plan_id'])) {
            $this->ensureSameMerchant($subscription->customer_id, $data['plan_id']);
        }

        $subscription->update($data);
        return response()->json($subscription->fresh()->load(['customer', 'plan']));
    }

    public function destroy(Subscription $subscription)
    {
        if ($subscription->usageEvents()->exists()) {
            return response()->json(['message' => 'A subscription with usage history cannot be deleted.'], 409);
        }

        $subscription->delete();
        return response()->noContent();
    }

    private function ensureSameMerchant(int $customerId, int $planId): void
    {
        $customer = Customer::findOrFail($customerId);
        $plan = Plan::findOrFail($planId);
        abort_unless($customer->merchant_id === $plan->merchant_id, 422, 'Customer and plan must belong to the same merchant.');
    }
}
