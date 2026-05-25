/**
 * Chart.js initialization - loads data from API endpoints
 */
const chartColors = [
    '#2563eb', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6',
    '#06b6d4', '#ec4899', '#84cc16', '#64748b'
];

function destroyChart(id) {
    const existing = Chart.getChart(id);
    if (existing) existing.destroy();
}

async function fetchChartData(url) {
    const res = await fetch(url);
    if (!res.ok) throw new Error('Chart data load failed');
    return res.json();
}

async function initUserCharts(userId) {
    const base = BASE_URL + '/charts/user_chart_data.php';
    const params = new URLSearchParams();
    if (userId) params.set('user_id', userId);
    const filterForm = document.getElementById('chartsFilterForm');
    if (filterForm) {
        new FormData(filterForm).forEach((v, k) => { if (v) params.set(k, v); });
    }
    const q = '?' + params.toString();

    try {
        const data = await fetchChartData(base + q);

        if (document.getElementById('pieCategory')) {
            destroyChart('pieCategory');
            new Chart(document.getElementById('pieCategory'), {
                type: 'pie',
                data: {
                    labels: data.category.labels,
                    datasets: [{ data: data.category.values, backgroundColor: chartColors }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 1200, easing: 'easeOutQuart' },
                    plugins: { legend: { position: 'right' } }
                }
            });
        }

        if (document.getElementById('barMonthly')) {
            destroyChart('barMonthly');
            new Chart(document.getElementById('barMonthly'), {
                type: 'bar',
                data: {
                    labels: data.monthly.labels,
                    datasets: [{ label: 'Expenses', data: data.monthly.expenses, backgroundColor: '#ef4444' }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 1200, easing: 'easeOutQuart' }
                }
            });
        }

        if (document.getElementById('lineIncomeExpense')) {
            destroyChart('lineIncomeExpense');
            new Chart(document.getElementById('lineIncomeExpense'), {
                type: 'line',
                data: {
                    labels: data.trend.labels,
                    datasets: [
                        { label: 'Income', data: data.trend.income, borderColor: '#10b981', tension: 0.3 },
                        { label: 'Expenses', data: data.trend.expenses, borderColor: '#ef4444', tension: 0.3 }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: { duration: 1200, easing: 'easeOutQuart' }
                }
            });
        }

        if (document.getElementById('barCompare')) {
            destroyChart('barCompare');
            new Chart(document.getElementById('barCompare'), {
                type: 'bar',
                data: {
                    labels: data.compare.labels,
                    datasets: [{ label: 'Spending', data: data.compare.values, backgroundColor: ['#10b981', '#ef4444'] }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }

        if (document.getElementById('lineSavings')) {
            destroyChart('lineSavings');
            new Chart(document.getElementById('lineSavings'), {
                type: 'line',
                data: {
                    labels: data.savings.labels,
                    datasets: [{ label: 'Savings', data: data.savings.values, borderColor: '#2563eb', fill: true, backgroundColor: 'rgba(37,99,235,0.1)', tension: 0.3 }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }

        if (document.getElementById('doughnutPayment')) {
            destroyChart('doughnutPayment');
            new Chart(document.getElementById('doughnutPayment'), {
                type: 'doughnut',
                data: {
                    labels: data.payment.labels,
                    datasets: [{ data: data.payment.values, backgroundColor: chartColors }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });
        }
    } catch (e) {
        console.error(e);
    }
}

async function initAdminCharts() {
    const data = await fetchChartData(BASE_URL + '/charts/admin_chart_data.php');

    if (document.getElementById('adminUserChart')) {
        destroyChart('adminUserChart');
        new Chart(document.getElementById('adminUserChart'), {
            type: 'bar',
            data: {
                labels: data.top_spenders.labels,
                datasets: [{ label: 'Total Expenses', data: data.top_spenders.values, backgroundColor: '#2563eb' }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }

    if (document.getElementById('adminCategoryChart')) {
        destroyChart('adminCategoryChart');
        new Chart(document.getElementById('adminCategoryChart'), {
            type: 'pie',
            data: {
                labels: data.categories.labels,
                datasets: [{ data: data.categories.values, backgroundColor: chartColors }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const page = document.body.dataset.chartPage;
    const uid = document.body.dataset.userId || '';
    if (page === 'user') initUserCharts(uid);
    if (page === 'admin') initAdminCharts();
});
