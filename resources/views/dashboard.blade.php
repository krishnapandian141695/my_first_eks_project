<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Merchant Dashboard</title>
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
</head>
<body class="dashboard-shell">
    <header class="topbar">
        <div>
            <span class="eyebrow">Usage billing</span>
            <h1>Merchant Dashboard <span id="merchant-name">&mdash; loading</span></h1>
        </div>
        <div class="topbar-meta">LIVE <span class="status-dot"></span></div>
    </header>

    <main class="dashboard-content" data-merchant-id="{{ $merchantId }}">
        <section class="metric-grid" aria-label="Current cycle summary">
            <article class="metric-card metric-blue">
                <span class="metric-label">Current cycle usage</span>
                <strong id="cycle-usage">&mdash;</strong>
                <span class="metric-detail" id="cycle-allowance">Merchant usage this month</span>
            </article>
            <article class="metric-card metric-amber">
                <span class="metric-label">Projected overage revenue</span>
                <strong id="overage-revenue">&mdash;</strong>
                <span class="metric-detail">Current cycle projection</span>
            </article>
            <article class="metric-card metric-green">
                <span class="metric-label">Billing engine</span>
                <strong>Segment aware</strong>
                <span class="metric-detail">Plan changes preserve historical rates</span>
            </article>
        </section>

        <section class="dashboard-grid">
            <div class="panel usage-panel">
                <div class="panel-heading">
                    <div>
                        <span class="eyebrow">Customer ranking</span>
                        <h2>Top customers by usage</h2>
                    </div>
                    <span class="panel-period">This month</span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead><tr><th>Customer</th><th>Usage</th><th>Share</th></tr></thead>
                        <tbody id="customer-rows"><tr><td colspan="3" class="empty-state">Loading usage data...</td></tr></tbody>
                    </table>
                </div>
            </div>

            <aside class="side-stack">
                <section class="panel risk-panel">
                    <div class="panel-heading"><div><span class="eyebrow">Retention signal</span><h2>Churn risk</h2></div><span class="risk-count" id="risk-count">0</span></div>
                    <div id="risk-list" class="risk-list"><p class="empty-state">No risk signals loaded.</p></div>
                </section>
                <section class="panel status-panel">
                    <div class="panel-heading"><div><span class="eyebrow">Operations</span><h2>System status</h2></div><span class="healthy">Healthy</span></div>
                    <ul class="status-list">
                        <li><span class="status-dot"></span> Plan pricing cache <b>active</b></li>
                        <li><span class="status-dot"></span> Daily aggregation <b>queued</b></li>
                        <li><span class="status-dot"></span> Usage endpoint <b>120 req/min</b></li>
                    </ul>
                </section>
            </aside>
        </section>

        <section class="panel trend-panel">
            <div class="panel-heading"><div><span class="eyebrow">Volume</span><h2>Daily usage trend</h2></div><span class="panel-period">Last 30 days</span></div>
            <div class="trend-placeholder" aria-label="Daily merchant usage for the last 30 days">
                <div id="trend-chart" class="trend-chart" role="img" aria-label="Daily usage chart"></div>
                <div class="trend-axis"><span id="trend-start"></span><span id="trend-end"></span></div>
            </div>
        </section>
    </main>
    <script>
        window.dashboardMerchantId = @json($merchantId);
    </script>
</body>
</html>
