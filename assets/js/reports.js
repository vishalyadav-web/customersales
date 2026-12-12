/**
 * SalesPulse — Reports & Analytics Script
 */

let reportsTrendChart = null;
let paymentMethodsChart = null;

document.addEventListener('DOMContentLoaded', function () {
    // 1. Custom Date Toggle
    const periodSelect = document.getElementById('reportPeriodSelect');
    const customDateWrap = document.getElementById('customDateRangeWrap');

    if (periodSelect && customDateWrap) {
        periodSelect.addEventListener('change', function () {
            if (this.value === 'custom') {
                customDateWrap.style.display = 'flex';
            } else {
                customDateWrap.style.display = 'none';
            }
        });
    }

    // 2. Report Sales & Profit Trend Chart
    const trendCanvas = document.getElementById('reportTrendChart');
    if (trendCanvas) {
        const labels = JSON.parse(trendCanvas.getAttribute('data-labels') || '[]');
        const sales = JSON.parse(trendCanvas.getAttribute('data-sales') || '[]');
        const profit = JSON.parse(trendCanvas.getAttribute('data-profit') || '[]');
        const currency = trendCanvas.getAttribute('data-currency') || '₹';

        const ctx = trendCanvas.getContext('2d');

        reportsTrendChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Sales Amount',
                        data: sales,
                        backgroundColor: '#4f46e5',
                        borderRadius: 6,
                    },
                    {
                        label: 'Profit Amount',
                        data: profit,
                        backgroundColor: '#10b981',
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: { font: { family: 'Inter', size: 12, weight: 600 } }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return ` ${ctx.dataset.label}: ${currency} ${Number(ctx.raw).toLocaleString(undefined, { minimumFractionDigits: 2 })}`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: 'Inter', size: 11 }, color: '#94a3b8' }
                    },
                    y: {
                        border: { dash: [4, 4] },
                        grid: { color: '#f1f5f9' },
                        ticks: {
                            font: { family: 'Inter', size: 11 },
                            color: '#94a3b8',
                            callback: function (val) {
                                return currency + ' ' + Number(val).toLocaleString();
                            }
                        }
                    }
                }
            }
        });
    }

    // 3. Payment Methods Chart
    const methodCanvas = document.getElementById('paymentMethodChart');
    if (methodCanvas) {
        const labels = JSON.parse(methodCanvas.getAttribute('data-labels') || '[]');
        const data = JSON.parse(methodCanvas.getAttribute('data-data') || '[]');
        const currency = methodCanvas.getAttribute('data-currency') || '₹';

        const ctx = methodCanvas.getContext('2d');
        paymentMethodsChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: [
                        '#4f46e5',
                        '#06b6d4',
                        '#10b981',
                        '#f59e0b',
                        '#ec4899',
                        '#8b5cf6'
                    ],
                    borderWidth: 2,
                    borderColor: '#ffffff',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '65%',
                plugins: {
                    legend: {
                        position: 'right',
                        labels: { font: { family: 'Inter', size: 11 } }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return ` ${ctx.label}: ${currency} ${Number(ctx.raw).toLocaleString(undefined, { minimumFractionDigits: 2 })}`;
                            }
                        }
                    }
                }
            }
        });
    }
});
