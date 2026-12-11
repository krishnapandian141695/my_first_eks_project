<<<<<<< HEAD
<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## Subscription billing system

### Setup and run

Requirements: PHP 8.3+, Composer, SQLite or MySQL, and Node.js 20+.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan db:seed
npm install
npm run build
php artisan serve
```

The seeder creates two demo merchants, plans, customers, active subscriptions,
and current/previous-month usage so the merchant dashboards have records to
show. It is safe to run again. Open `/` for the first merchant or
`/dashboard/{merchant-id}` for a specific merchant. The JSON contract is at
`/api/merchants/{id}/dashboard`. Run `php artisan test` for the automated checks. For
production, set `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`, configure a
worker with `php artisan queue:work`, and run the scheduler/worker process.

### API request reference

All JSON requests should send `Content-Type: application/json` and
`Accept: application/json`. Resource IDs below are examples.

```text
GET    /api/merchants
POST   /api/merchants              {"name":"Acme Corp"}
GET    /api/merchants/1
PATCH  /api/merchants/1            {"name":"Acme Updated"}
DELETE /api/merchants/1

GET    /api/plans?merchant_id=1
POST   /api/plans                  {"merchant_id":1,"name":"Growth","base_price_minor":5000,"billing_cycle":"monthly","included_units":250000,"overage_rate_minor":20,"is_active":true}
GET    /api/plans/1
PATCH  /api/plans/1                {"base_price_minor":6000}
DELETE /api/plans/1

GET    /api/customers?merchant_id=1
POST   /api/customers              {"merchant_id":1,"name":"Beta Retail"}
GET    /api/customers/1
PATCH  /api/customers/1            {"name":"Beta Updated"}
DELETE /api/customers/1

GET    /api/subscriptions?customer_id=1
POST   /api/subscriptions          {"customer_id":1,"plan_id":1,"starts_at":"2026-09-01 00:00:00","status":"active"}
GET    /api/subscriptions/1
PATCH  /api/subscriptions/1        {"status":"ended"}
DELETE /api/subscriptions/1

POST   /api/usage                  {"customer_id":1,"quantity":100,"occurred_at":"2026-09-22 12:00:00"}
	Header: Idempotency-Key: usage-event-001
GET    /api/merchants/1/dashboard
```

Plans and customers with subscriptions/history cannot be deleted; the API
returns `409` and they should be deactivated or ended instead. Subscription
creation rejects customer/plan pairs belonging to different merchants.

### Deletion policy

Application records use Laravel soft deletes: users, merchants, plans,
customers, subscriptions, usage events, daily aggregates, invoices, and
invoice line items retain their rows with `deleted_at` populated. Normal
queries exclude those records, while `withTrashed()` supports audit and
recovery workflows. Cache, queue, session, password-reset, and access-token
tables are infrastructure state and intentionally do not use soft deletes.

### Architecture summary

HTTP concerns are kept in controllers and form requests. `RecordUsageEventAction`
owns idempotent ingestion and dispatches `AggregateCustomerUsageDay`. The
aggregator owns chunked raw-event reads. `BillingCalculator` is a pure billing
boundary over persisted daily totals, and `GenerateInvoice` owns the queued
invoice transaction. The dashboard controller is a read model assembled from
usage events and cached plan pricing; the Blade view only renders that API
contract.

The API records usage with `POST /api/usage`. Every request requires an
`Idempotency-Key`; the database unique constraint is the final protection
against duplicate delivery. The endpoint is limited to 120 requests per
minute per API key (or IP address when no key is supplied).

### Billing behavior

Usage events retain the customer, merchant, and subscription segment active at
`occurred_at`. A queued `AggregateCustomerUsageDay` job reads events in
chunks of 1,000 and upserts daily totals. `GenerateInvoice` calculates each
subscription segment independently: base price and included units are prorated
by segment days, then overage is charged only above that segment's prorated
allowance. This means an upgrade or downgrade mid-cycle cannot reprice earlier
usage. Money is stored as integer minor units.

### Scale and data design

Merchants, plans, customers, subscriptions, events, daily aggregates, invoices,
and invoice line items are normalized tables. The high-write event table has a
unique idempotency key plus indexes on customer/time, subscription/time, and
merchant ownership. Daily aggregates have a unique customer/subscription/date
key, so billing and dashboards do not scan the raw event history.

At 50L+ events, retain events in a time-based partitioned table (monthly or
weekly, depending on retention), archive closed partitions, and keep the
aggregate table as the reporting store. A separate write database or queue
consumer can absorb ingestion spikes; dashboard reads should use aggregates or
read replicas. The current implementation already uses chunked reads and can
be moved to Redis-backed queues without changing the API contract.

### Cache strategy

Plan pricing is cached as `plan:{id}` for 10 minutes. Plan save/delete events
actively invalidate that key, so a price change is visible immediately while
the TTL limits the impact of an interrupted invalidation. Array cache is used
in tests; Redis is suitable in production.

The dashboard endpoint returns its merchant name, current-month usage total,
top five customers by current-month usage, 30 days of merchant-scoped usage,
projected overage revenue in minor units, and customers whose usage fell by
more than 50% versus the previous calendar month.

### Assumptions and trade-offs

Events are accepted only when a subscription is active at the supplied event
timestamp. A monthly cycle is represented by the subscription start-date
anniversary; daily allowance and base price are prorated by elapsed segment
days. Late events can safely rebuild a day because aggregation is an upsert,
but production would add a finalized-cycle policy and reconciliation command.

The exercise uses Laravel's array cache and synchronous test queue to keep local
setup small. Redis is the intended production cache/queue. The dashboard uses
raw events for its current-month ranking because that is easy to reason about;
with more time, I would add merchant-month and merchant-day reporting tables,
database partition management, API authentication, authorization policies, and
an outbox for guaranteed event-to-job dispatch.

### Submission notes

The `/prompts` directory contains the prompt log for AI-assisted development.
A narrated 5-10 minute walkthrough still needs to be recorded by the submitter;
the repository contains the exact routes and commands needed to demonstrate
usage ingestion, retry behavior, aggregation, plan changes, invoice math, and
the dashboard.

## Requirement coverage

This section maps the requested brief to the current implementation.

| Requested capability        | Implementation and verification                                                                                                                                                                                                        |
| --------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| Multi-tenant merchants      | `merchants` owns plans and customers. Foreign keys and cascade rules preserve tenant ownership. Merchant CRUD is exposed through `/api/merchants`.                                                                                     |
| Plans and pricing           | Plans store integer minor-unit prices, billing cycle, allowance, overage rate, and active state. Plan pricing is cached by `plan:{id}` and invalidated on save/delete.                                                                 |
| Customer subscriptions      | Customers subscribe through `/api/subscriptions`. Subscription records retain plan history with `starts_at`, `ends_at`, and status. Cross-merchant customer/plan combinations return `422`.                                            |
| High-volume usage ingestion | `POST /api/usage` validates the customer and active subscription, stores the subscription segment, has customer/time and subscription/time indexes, and is rate-limited to 120 requests per minute.                                    |
| Idempotency                 | `Idempotency-Key` is mandatory. A unique database key prevents duplicate events during concurrent retries; the same request returns the existing event with `200`.                                                                     |
| Daily aggregation           | `AggregateCustomerUsageDay` reads raw events in chunks of 1,000 and upserts totals by customer, subscription, and date.                                                                                                                |
| Billing and proration       | `BillingCalculator` bills every subscription segment independently. Base price and included units are prorated by segment days; overage uses the segment's own rate. `GenerateInvoice` writes an idempotent invoice and line items.    |
| Mid-cycle plan changes      | Events retain `subscription_id`, so usage before an upgrade/downgrade remains attached to the original plan rate and usage after it uses the new plan rate. Covered by the billing feature test.                                       |
| Merchant dashboard          | `GET /api/merchants/{merchant}/dashboard` returns top five current-month customers, projected overage revenue, and customers whose usage dropped by more than 50% month over month. `/dashboard/{merchant}` renders the responsive UI. |
| CRUD API                    | Merchants, plans, customers, and subscriptions each have `apiResource` routes with validation, pagination, read/update/delete behavior, and relationship checks.                                                                       |
| Soft deletes                | Users and all billing-domain models use Laravel `SoftDeletes`. Normal queries hide deleted records; `withTrashed()` supports recovery/audit. Infrastructure tables intentionally remain hard-deletable.                                |
| Schema lifecycle            | Fresh migrations, rollback, and clean re-migration were run successfully. The default database was reset with `migrate:fresh --force` and contains no business data.                                                                   |

## Verification record

The following checks were run after the implementation changes:

```text
php artisan migrate:fresh --force                         PASS
php artisan migrate:rollback --env=testing --force        PASS
php artisan migrate --env=testing --force                  PASS
php artisan test                                           PASS: 7 tests, 43 assertions
php artisan route:list --path=api                          PASS: 22 API routes
php artisan view:cache                                     PASS
npm run build                                              PASS
```

The live HTTP CRUD flow was also exercised on port `8001`:

```text
POST merchant       201 Created
POST customer       201 Created
POST plan           201 Created
POST subscription   201 Created
GET collections     200 OK
PATCH resources     200 OK
DELETE resources    204 No Content
```

The temporary HTTP records were deleted after the check. The default database
was then freshly migrated without running seeders, leaving the business tables
empty. Soft-delete columns were confirmed on users, merchants, plans,
customers, subscriptions, usage events, daily aggregates, invoices, and
invoice line items.

## Operational runbook

### Reset all local data

This is destructive and should only be used for a local exercise database:

```bash
php artisan migrate:fresh --force
```

Do not use that command against production. For a normal deployment use:

```bash
php artisan migrate --force
php artisan queue:work
```

### Test the usage endpoint

```bash
curl -X POST http://127.0.0.1:8001/api/usage \
	-H 'Accept: application/json' \
	-H 'Content-Type: application/json' \
	-H 'Idempotency-Key: usage-event-001' \
	-d '{"customer_id":1,"quantity":100,"occurred_at":"2026-09-22 12:00:00"}'
```

Repeat the same request with the same key to verify replay handling. Use a new
key for a different event.

### Test the dashboard

```bash
curl -H 'Accept: application/json' \
	http://127.0.0.1:8001/api/merchants/1/dashboard
```

The merchant must exist and have customer/subscription data for non-empty
metrics. The browser dashboard is available at
`http://127.0.0.1:8001/dashboard/1`.

## Known exercise limitations

- Authentication and authorization policies are not included; the exercise
  focuses on billing correctness and tenant relationship validation.
- The dashboard ranking currently reads raw events for simplicity. Production
  traffic should use merchant-day/month reporting aggregates or a read replica.
- The dashboard trend is calculated from raw events for the last 30 days;
  larger deployments should move this read to daily aggregates.
- The prompt log is included in `/prompts/README.md`. Screenshots of the actual
  IDE chat panel and the narrated walkthrough video must be added manually to
  satisfy an external submission portal's artifact requirements.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
=======
# my_first_eks_project
Practise along with Rich
>>>>>>> b3818ade35b28bb5ae2aa7c77de8664487e6dfff
