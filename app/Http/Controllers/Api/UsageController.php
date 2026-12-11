<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUsageEventRequest;
use App\Actions\RecordUsageEventAction;

class UsageController extends Controller
{
    public function __construct(private RecordUsageEventAction $recordUsage) {}

    public function store(StoreUsageEventRequest $request)
    {
        $result = $this->recordUsage->execute(
            customerId: $request->integer('customer_id'),
            quantity: $request->integer('quantity'),
            occurredAt: $request->date('occurred_at'),
            idempotencyKey: $request->header('Idempotency-Key'),
        );

        return response()->json(
            $result->event,
            $result->wasReplayed ? 200 : 201
        );
    }
}
