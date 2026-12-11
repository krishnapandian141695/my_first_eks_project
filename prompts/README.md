# Prompt Log

This log records the AI-assisted prompts used during implementation. The original
chat/IDE panel is the source of truth for the requested work; screenshots of that
panel should be added here before submission if the evaluator requires image
attachments.

## Prompt 1: Requirements implementation

> please check all the below requirement satisfy in my current folder if not please change with the below, Brief: Subscription Billing & Usage-Metering System ...
>
> Implement the normalized schema, idempotent POST /usage endpoint, queued chunked aggregation, cycle-end invoicing with proration and overage, plan caching, merchant dashboard, rate limiting, tests, and mid-cycle plan change handling.

## Prompt 2: Submission requirements

> please read the final requirements also that is in below ...
>
> Review the suggested dashboard wireframe and final submission requirements, including README architecture and trade-offs, prompt log, and narrated screen recording expectations.

## Work completed from prompts

- Added subscription-segment-aware usage events and daily aggregates.
- Added idempotent ingestion, chunked aggregation, invoice generation, caching, dashboard API, and tests.
- Added the responsive dashboard view at `/dashboard/{merchant-id}`.
- Expanded the README with setup, architecture, scale decisions, assumptions, and trade-offs.

## Recording checklist

1. Start the app and open `/dashboard/1`.
2. Show `routes/api.php` and the usage idempotency middleware.
3. Explain the usage event and aggregate indexes.
4. Run `php artisan test` and show the proration test.
5. Explain `AggregateCustomerUsageDay`, `BillingCalculator`, and `GenerateInvoice`.
6. Show plan cache invalidation and the 50L+ scaling notes in the README.
