const merchantId = window.dashboardMerchantId;

if (merchantId) {
    fetch(`/api/merchants/${merchantId}/dashboard`)
        .then((response) => {
            if (!response.ok) throw new Error("Dashboard data unavailable");
            return response.json();
        })
        .then((data) => {
            const customers = data.top_customers_by_usage ?? [];
            const totalUsage = data.current_month_usage_units ??
                customers.reduce((sum, customer) => sum + customer.units, 0);
            document.querySelector("#merchant-name").textContent =
                `— ${data.merchant_name}`;
            document.querySelector("#cycle-usage").textContent =
                `${totalUsage.toLocaleString()} units`;
            document.querySelector("#cycle-allowance").textContent =
                `Across ${data.customer_count} merchant customers`;
            document.querySelector("#overage-revenue").textContent =
                `₹ ${(data.projected_overage_revenue_minor ?? 0).toLocaleString()}`;
            const customerRows = document.querySelector("#customer-rows");
            if (customers.length) {
                customerRows.replaceChildren(
                    ...customers.map((customer) => {
                        const row = document.createElement("tr");
                        const name = document.createElement("td");
                        name.textContent =
                            customer.name ?? `Customer #${customer.customer_id}`;
                        const usage = document.createElement("td");
                        usage.textContent = customer.units.toLocaleString();
                        const share = document.createElement("td");
                        share.className = "usage-share";
                        share.textContent = `${
                            totalUsage
                                ? Math.round((customer.units / totalUsage) * 100)
                                : 0
                        }%`;
                        row.append(name, usage, share);
                        return row;
                    }),
                );
            } else {
                customerRows.innerHTML =
                    '<tr><td colspan="3" class="empty-state">No usage recorded this month.</td></tr>';
            }

            const risks = data.churn_risk_customers ?? [];
            document.querySelector("#risk-count").textContent = risks.length;
            const riskList = document.querySelector("#risk-list");
            if (risks.length) {
                riskList.replaceChildren(
                    ...risks.map((risk) => {
                        const item = document.createElement("div");
                        item.className = "risk-item";
                        const name = document.createElement("span");
                        name.textContent =
                            risk.name ?? `Customer #${risk.customer_id}`;
                        const drop = document.createElement("b");
                        drop.textContent = `${Math.round(
                            (1 - risk.current_month_units / risk.previous_month_units) *
                                100,
                        )}% drop`;
                        item.append(name, drop);
                        return item;
                    }),
                );
            } else {
                riskList.innerHTML =
                    '<p class="empty-state">No usage drops above 50%.</p>';
            }

            const dailyUsage = data.daily_usage ?? [];
            const trendChart = document.querySelector("#trend-chart");
            const maxDailyUsage = Math.max(...dailyUsage.map((day) => day.units), 1);
            trendChart.replaceChildren(
                ...dailyUsage.map((day) => {
                    const bar = document.createElement("span");
                    bar.className = "trend-bar";
                    bar.style.height = `${day.units ? Math.max(4, (day.units / maxDailyUsage) * 100) : 2}%`;
                    bar.title = `${day.date}: ${day.units.toLocaleString()} units`;
                    return bar;
                }),
            );
            document.querySelector("#trend-start").textContent =
                dailyUsage[0]?.date ?? "";
            document.querySelector("#trend-end").textContent =
                dailyUsage[dailyUsage.length - 1]?.date ?? "";
        })
        .catch((error) => {
            console.error("Failed to load merchant dashboard", error);
            document.querySelector("#merchant-name").textContent =
                "— Dashboard unavailable";
            document.querySelector("#cycle-usage").textContent = "Unavailable";
            document.querySelector("#cycle-allowance").textContent =
                "Check the dashboard API response and server logs";
            document.querySelector("#overage-revenue").textContent =
                "Unavailable";
            document.querySelector("#customer-rows").innerHTML =
                '<tr><td colspan="3" class="empty-state">Dashboard data could not be loaded.</td></tr>';
            document.querySelector("#risk-list").innerHTML =
                '<p class="empty-state">Dashboard data could not be loaded.</p>';
            document.querySelector("#trend-chart").replaceChildren();
        });
}
