/**
 * Advanced Analytics Charts — animated Chart.js with filter refresh
 */
(function () {
    const palette = ['#6366f1', '#8b5cf6', '#ec4899', '#f43f5e', '#f97316', '#eab308', '#22c55e', '#14b8a6', '#3b82f6'];
    const chartInstances = {};

    function destroy(id) {
        if (chartInstances[id]) {
            chartInstances[id].destroy();
            delete chartInstances[id];
        }
        const c = Chart.getChart(id);
        if (c) c.destroy();
    }

    function animOpts(extra = {}) {
        return {
            responsive: true,
            maintainAspectRatio: false,
            animation: {
                duration: 1200,
                easing: 'easeOutQuart',
            },
            plugins: {
                legend: { position: 'bottom', labels: { usePointStyle: true, padding: 14 } },
            },
            ...extra,
        };
    }

    function showLoading(show) {
        document.querySelectorAll('.chart-loading').forEach(el => {
            el.classList.toggle('hidden', !show);
        });
    }

    function renderCharts(data) {
        const ch = data.charts || {};

        if (document.getElementById('chartCategoryPie')) {
            destroy('chartCategoryPie');
            chartInstances.chartCategoryPie = new Chart(document.getElementById('chartCategoryPie'), {
                type: 'pie',
                data: {
                    labels: ch.category_pie?.labels || [],
                    datasets: [{
                        data: ch.category_pie?.values || [],
                        backgroundColor: palette,
                        borderWidth: 2,
                        borderColor: 'transparent',
                    }],
                },
                options: animOpts(),
            });
        }

        if (document.getElementById('chartCategoryDoughnut')) {
            destroy('chartCategoryDoughnut');
            chartInstances.chartCategoryDoughnut = new Chart(document.getElementById('chartCategoryDoughnut'), {
                type: 'doughnut',
                data: {
                    labels: ch.category_doughnut?.labels || [],
                    datasets: [{
                        data: ch.category_doughnut?.values || [],
                        backgroundColor: palette,
                        hoverOffset: 12,
                    }],
                },
                options: animOpts({ cutout: '62%' }),
            });
        }

        if (document.getElementById('chartMonthlyBar')) {
            destroy('chartMonthlyBar');
            chartInstances.chartMonthlyBar = new Chart(document.getElementById('chartMonthlyBar'), {
                type: 'bar',
                data: {
                    labels: ch.monthly_bar?.labels || [],
                    datasets: [
                        { label: 'Expenses', data: ch.monthly_bar?.expenses || [], backgroundColor: 'rgba(239,68,68,0.8)', borderRadius: 6 },
                        { label: 'Income', data: ch.monthly_bar?.income || [], backgroundColor: 'rgba(16,185,129,0.8)', borderRadius: 6 },
                    ],
                },
                options: animOpts({ scales: { y: { beginAtZero: true } } }),
            });
        }

        if (document.getElementById('chartTrendArea')) {
            destroy('chartTrendArea');
            chartInstances.chartTrendArea = new Chart(document.getElementById('chartTrendArea'), {
                type: 'line',
                data: {
                    labels: ch.trend_area?.labels || [],
                    datasets: [
                        {
                            label: 'Income',
                            data: ch.trend_area?.income || [],
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16,185,129,0.15)',
                            fill: true,
                            tension: 0.4,
                        },
                        {
                            label: 'Expenses',
                            data: ch.trend_area?.expenses || [],
                            borderColor: '#ef4444',
                            backgroundColor: 'rgba(239,68,68,0.1)',
                            fill: true,
                            tension: 0.4,
                        },
                        {
                            label: 'Savings',
                            data: ch.trend_area?.savings || [],
                            borderColor: '#6366f1',
                            backgroundColor: 'rgba(99,102,241,0.1)',
                            fill: true,
                            tension: 0.4,
                        },
                    ],
                },
                options: animOpts({ scales: { y: { beginAtZero: true } } }),
            });
        }

        if (document.getElementById('chartBudgetCompare')) {
            destroy('chartBudgetCompare');
            chartInstances.chartBudgetCompare = new Chart(document.getElementById('chartBudgetCompare'), {
                type: 'bar',
                data: {
                    labels: ch.budget_compare?.labels || [],
                    datasets: [
                        { label: 'Budget', data: ch.budget_compare?.budget || [], backgroundColor: 'rgba(37,99,235,0.7)', borderRadius: 6 },
                        { label: 'Spent', data: ch.budget_compare?.spent || [], backgroundColor: 'rgba(239,68,68,0.8)', borderRadius: 6 },
                    ],
                },
                options: animOpts({ scales: { y: { beginAtZero: true } } }),
            });
        }

        if (document.getElementById('chartWeekend')) {
            destroy('chartWeekend');
            chartInstances.chartWeekend = new Chart(document.getElementById('chartWeekend'), {
                type: 'bar',
                data: {
                    labels: ch.weekend_bar?.labels || [],
                    datasets: [{ data: ch.weekend_bar?.values || [], backgroundColor: ['#3b82f6', '#f59e0b'], borderRadius: 8 }],
                },
                options: animOpts({ scales: { y: { beginAtZero: true } } }),
            });
        }

        if (document.getElementById('chartDayHeat')) {
            destroy('chartDayHeat');
            const vals = ch.day_heatmap?.values || [];
            const max = Math.max(...vals, 1);
            const colors = vals.map(v => {
                const a = 0.25 + (v / max) * 0.75;
                return `rgba(99, 102, 241, ${a})`;
            });
            chartInstances.chartDayHeat = new Chart(document.getElementById('chartDayHeat'), {
                type: 'bar',
                data: {
                    labels: ch.day_heatmap?.labels || [],
                    datasets: [{ label: 'Spend', data: vals, backgroundColor: colors, borderRadius: 6 }],
                },
                options: animOpts({
                    indexAxis: 'y',
                    scales: { x: { beginAtZero: true } },
                    plugins: { legend: { display: false } },
                }),
            });
        }
    }

    function renderInsightBlock(containerId, insights) {
        const el = document.getElementById(containerId);
        if (!el) return;
        if (!insights?.length) return;
        el.innerHTML = insights.map(ins => {
            const type = ins.type || 'info';
            const icon = ins.icon || 'bi-lightbulb';
            return `<div class="insight-item insight-${type}"><i class="bi ${icon}"></i><span>${escapeHtml(ins.message)}</span></div>`;
        }).join('');
    }

    function escapeHtml(s) {
        const d = document.createElement('div');
        d.textContent = s;
        return d.innerHTML;
    }

    function updateKpis(kpis) {
        const map = {
            kpiExpenses: kpis.total_expenses,
            kpiSavings: kpis.total_savings,
            kpiGrowth: kpis.expense_growth_pct,
            kpiBudget: kpis.budget_usage_pct,
        };
        Object.keys(map).forEach(id => {
            const el = document.getElementById(id);
            if (el) el.dataset.count = map[id];
        });
        const hi = document.getElementById('kpiHighestCat');
        if (hi && kpis.highest_category) {
            hi.textContent = kpis.highest_category.category_name + ' — ₹' + Number(kpis.highest_category.total).toLocaleString('en-IN');
        }
        const lo = document.getElementById('kpiLowestCat');
        if (lo && kpis.lowest_category) {
            lo.textContent = kpis.lowest_category.category_name + ' — ₹' + Number(kpis.lowest_category.total).toLocaleString('en-IN');
        }
        if (typeof window.animateKpiCards === 'function') window.animateKpiCards();
    }

    async function loadAdvancedAnalytics() {
        const form = document.getElementById('analyticsFilterForm');
        if (!form) return;
        const params = new URLSearchParams(new FormData(form));
        const uid = document.body.dataset.userId || '';
        if (uid) params.set('user_id', uid);

        showLoading(true);
        try {
            const url = BASE_URL + '/charts/advanced_analytics_data.php?' + params.toString();
            const res = await fetch(url);
            if (!res.ok) throw new Error('Failed to load analytics');
            const data = await res.json();

            updateKpis(data.kpis || {});
            renderCharts(data);
            const ins = data.insights || {};
            renderInsightBlock('insightsOverview', ins.overview);
            renderInsightBlock('insightsCategory', ins.category);
            renderInsightBlock('insightsTrend', ins.trend);
            renderInsightBlock('insightsBudget', ins.budget);
            renderInsightBlock('insightsWeekend', ins.weekend);
            renderInsightBlock('insightsPrediction', ins.prediction);

            const predEl = document.getElementById('predictionList');
            if (predEl && data.predictions?.items) {
                predEl.innerHTML = data.predictions.items.map(p => `
                    <div class="prediction-card">
                        <strong>${escapeHtml(p.category)}</strong>
                        <p class="mb-0 small">20% reduction → save <strong>₹${Number(p.monthly_save_20pct).toLocaleString('en-IN')}</strong>/mo
                        (₹${Number(p.yearly_save_20pct).toLocaleString('en-IN')}/yr)</p>
                    </div>`).join('');
            }
        } catch (e) {
            console.error(e);
        } finally {
            showLoading(false);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (document.body.dataset.advancedAnalytics !== '1') return;

        loadAdvancedAnalytics();
        const form = document.getElementById('analyticsFilterForm');
        if (form) {
            form.addEventListener('change', loadAdvancedAnalytics);
            form.querySelector('[type=submit]')?.addEventListener('click', function (e) {
                e.preventDefault();
                loadAdvancedAnalytics();
            });
        }
    });

    window.loadAdvancedAnalytics = loadAdvancedAnalytics;
})();
