/**
 * SalesPulse — Dashboard Charts & Realtime Analytics
 */

let salesProfitChartInstance = null;
let statusDonutChartInstance = null;

document.addEventListener('DOMContentLoaded', function () {
    initSalesProfitChart();
    initStatusDonutChart();
});

function initSalesProfitChart() {
    const canvas = document.getElementById('salesProfitChart');
    if (!canvas) return;

    const labels = JSON.parse(canvas.getAttribute('data-labels') || '[]');
    const sales = JSON.parse(canvas.getAttribute('data-sales') || '[]');
    const profit = JSON.parse(canvas.getAttribute('data-profit') || '[]');
    const currency = canvas.getAttribute('data-currency') || '₹';

    const ctx = canvas.getContext('2d');

    // Create subtle gradient fills
    const salesGrad = ctx.createLinearGradient(0, 0, 0, 300);
    salesGrad.addColorStop(0, 'rgba(79, 70, 229, 0.25)');
    salesGrad.addColorStop(1, 'rgba(79, 70, 229, 0.01)');

    const profitGrad = ctx.createLinearGradient(0, 0, 0, 300);
    profitGrad.addColorStop(0, 'rgba(16, 185, 129, 0.25)');
    profitGrad.addColorStop(1, 'rgba(16, 185, 129, 0.01)');

    salesProfitChartInstance = new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Sales Amount',
                    data: sales,
                    borderColor: '#4f46e5',
                    backgroundColor: salesGrad,
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2.5,
                    pointBackgroundColor: '#4f46e5',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                },
                {
                    label: 'Revenue / Profit',
                    data: profit,
                    borderColor: '#10b981',
                    backgroundColor: profitGrad,
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2.5,
                    pointBackgroundColor: '#10b981',
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                intersect: false,
                mode: 'index',
            },
            plugins: {
                legend: {
                    position: 'top',
                    align: 'end',
                    labels: {
                        usePointStyle: true,
                        boxWidth: 8,
                        font: { family: 'Inter', size: 12, weight: 600 }
                    }
                },
                tooltip: {
                    backgroundColor: '#0f172a',
                    titleFont: { family: 'Inter', size: 13 },
                    bodyFont: { family: 'Inter', size: 12 },
                    padding: 12,
                    cornerRadius: 8,
                    callbacks: {
                        label: function (context) {
                            let label = context.dataset.label || '';
                            if (label) label += ': ';
                            label += currency + ' ' + Number(context.parsed.y).toLocaleString(undefined, { minimumFractionDigits: 2 });
                            return label;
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

function initStatusDonutChart() {
    const canvas = document.getElementById('statusDonutChart');
    if (!canvas) return;

    const paidCount = parseFloat(canvas.getAttribute('data-paid') || '0');
    const pendingCount = parseFloat(canvas.getAttribute('data-pending') || '0');
    const partialCount = parseFloat(canvas.getAttribute('data-partial') || '0');

    const total = paidCount + pendingCount + partialCount;
    const ctx = canvas.getContext('2d');

    statusDonutChartInstance = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Paid', 'Pending', 'Partial'],
            datasets: [{
                data: total > 0 ? [paidCount, pendingCount, partialCount] : [1, 0, 0],
                backgroundColor: total > 0 ? ['#10b981', '#f59e0b', '#3b82f6'] : ['#e2e8f0', '#e2e8f0', '#e2e8f0'],
                borderWidth: 2,
                borderColor: '#ffffff',
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '72%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        usePointStyle: true,
                        boxWidth: 8,
                        padding: 16,
                        font: { family: 'Inter', size: 12, weight: 500 }
                    }
                },
                tooltip: {
                    enabled: total > 0,
                    backgroundColor: '#0f172a',
                    padding: 10,
                    cornerRadius: 6,
                    callbacks: {
                        label: function (context) {
                            return ` ${context.label}: ${context.raw} transactions`;
                        }
                    }
                }
            }
        }
    });
}
