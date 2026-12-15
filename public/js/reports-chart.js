// public/js/reports-chart.js
(function () {
    function initReportChart() {
        const canvas = document.getElementById('reportChart');
        if (!canvas || !window.Chart) return;

        const labels = window.__reportChartLabels || [];
        const data = window.__reportChartData || [];

        const ctx = canvas.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 280);
        gradient.addColorStop(0, 'rgba(41, 140, 55, 0.35)');
        gradient.addColorStop(1, 'rgba(41, 140, 55, 0.02)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Tiket',
                    data: data,
                    borderColor: '#298c37',
                    backgroundColor: gradient,
                    borderWidth: 2.5,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#298c37',
                    pointBorderWidth: 2.5,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#0b1220',
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: false,
                    }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#6b7280' } },
                    y: { beginAtZero: true, grid: { color: '#f3f4f6' }, ticks: { color: '#6b7280', precision: 0 } }
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initReportChart);
    } else {
        initReportChart();
    }
})();