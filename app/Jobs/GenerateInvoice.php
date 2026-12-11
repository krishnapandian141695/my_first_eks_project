<?php

namespace App\Jobs;

use App\Models\Customer;
use App\Models\Invoice;
use App\Services\BillingCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class GenerateInvoice implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $customerId,
        public string $cycleStart,
        public string $cycleEnd,
    ) {}

    public function handle(BillingCalculator $calculator): void
    {
        $customer = Customer::findOrFail($this->customerId);
        $start = CarbonImmutable::parse($this->cycleStart)->startOfDay();
        $end = CarbonImmutable::parse($this->cycleEnd)->startOfDay();
        $calculation = $calculator->calculate($customer, $start, $end);

        DB::transaction(function () use ($customer, $start, $end, $calculation): void {
            $invoice = Invoice::updateOrCreate(
                [
                    'customer_id' => $customer->id,
                    'cycle_start' => $start->toDateString(),
                    'cycle_end' => $end->subDay()->toDateString(),
                ],
                [
                    ...collect($calculation)->except('line_items')->all(),
                    'status' => 'generated',
                    'generated_at' => now(),
                ],
            );
            $invoice->lineItems()->delete();
            $invoice->lineItems()->createMany($calculation['line_items']);
        });
    }
}
