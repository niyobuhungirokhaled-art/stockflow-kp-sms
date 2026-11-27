document.addEventListener('DOMContentLoaded', function() {
    try {
        // --- Sales Overview Line Chart ---
        const salesChartEl = document.getElementById('salesOverviewChart');
        if (salesChartEl) {
            const ctxTrend = salesChartEl.getContext('2d');
            
            // Read data attributes
            const datesAttr = salesChartEl.getAttribute('data-dates');
            const salesAttr = salesChartEl.getAttribute('data-sales');
            const currency = salesChartEl.getAttribute('data-currency') || 'TZS';

            let salesDates = [];
            let salesData = [];

            try {
                if (datesAttr) salesDates = JSON.parse(datesAttr);
                if (salesAttr) salesData = JSON.parse(salesAttr);
            } catch (jsonErr) {
                console.error('Error parsing sales chart data:', jsonErr);
            }

            if (!salesDates || salesDates.length === 0) {
                salesDates = ['Apr 25', 'Apr 29', 'May 3', 'May 7', 'May 11', 'May 15', 'May 19', 'May 23'];
                salesData = [1000000, 1500000, 3900000, 2400000, 3600000, 2100000, 4800000, 3100000];
            }

            // Subtle blue area gradient
            const gradient = ctxTrend.createLinearGradient(0, 0, 0, 300);
            gradient.addColorStop(0, 'rgba(59, 130, 246, 0.25)');
            gradient.addColorStop(1, 'rgba(59, 130, 246, 0.00)');

            new Chart(ctxTrend, {
                type: 'line',
                data: {
                    labels: salesDates,
                    datasets: [{
                        label: 'Sales',
                        data: salesData,
                        borderColor: '#3b82f6',
                        backgroundColor: gradient,
                        borderWidth: 2.5,
                        tension: 0.4,
                        fill: true,
                        pointBackgroundColor: '#3b82f6',
                        pointBorderColor: '#ffffff',
                        pointBorderWidth: 1.5,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0f172a',
                            titleFont: { family: 'Inter', size: 12, weight: 'bold' },
                            bodyFont: { family: 'Inter', size: 12 },
                            padding: 12,
                            cornerRadius: 8,
                            displayColors: false,
                            callbacks: {
                                label: function(context) {
                                    let label = context.dataset.label || '';
                                    if (label) {
                                        label += ': ';
                                    }
                                    if (context.parsed.y !== null) {
                                        label += currency + ' ' + context.parsed.y.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
                                    }
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: '#94a3b8', font: { size: 11 } }
                        },
                        y: {
                            grid: {
                                color: '#f1f5f9',
                                drawBorder: false
                            },
                            ticks: {
                                color: '#94a3b8',
                                font: { size: 11 },
                                callback: function(value) {
                                    if (value >= 1000000) {
                                        return (value / 1000000) + 'M';
                                    } else if (value >= 1000) {
                                        return (value / 1000) + 'K';
                                    }
                                    return value;
                                }
                            }
                        }
                    }
                }
            });
        }

        // --- Stock Summary Donut Chart with Center Text ---
        const stockChartEl = document.getElementById('stockSummaryChart');
        if (stockChartEl) {
            const ctxStock = stockChartEl.getContext('2d');
            
            const inStock = parseInt(stockChartEl.getAttribute('data-in-stock') || '0', 10);
            const lowStock = parseInt(stockChartEl.getAttribute('data-low-stock') || '0', 10);
            const outOfStock = parseInt(stockChartEl.getAttribute('data-out-of-stock') || '0', 10);
            const total = parseInt(stockChartEl.getAttribute('data-total') || '0', 10);

            new Chart(ctxStock, {
                type: 'doughnut',
                data: {
                    labels: ['In Stock', 'Low Stock', 'Out of Stock'],
                    datasets: [{
                        data: [inStock, lowStock, outOfStock],
                        backgroundColor: ['#10b981', '#f59e0b', '#ef4444'],
                        borderWidth: 0,
                        hoverOffset: 3
                    }]
                },
                plugins: [{
                    id: 'centerText',
                    afterDraw(chart) {
                        const { ctx, chartArea: { left, right, top, bottom, width, height } } = chart;
                        ctx.save();
                        
                        // Total Count Text
                        ctx.font = 'bold 20px Inter';
                        ctx.fillStyle = '#0f172a';
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'middle';
                        
                        // Format total with commas
                        const formattedTotal = total.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
                        ctx.fillText(formattedTotal, left + width / 2, top + height / 2 - 8);
                        
                        // Label "Products"
                        ctx.font = '500 10px Inter';
                        ctx.fillStyle = '#94a3b8';
                        ctx.fillText('Products', left + width / 2, top + height / 2 + 12);
                        
                        ctx.restore();
                    }
                }],
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '75%',
                    plugins: {
                        legend: { display: false },
                        tooltip: { enabled: true }
                    }
                }
            });
        }
    } catch (e) {
        console.error('Error rendering dashboard components:', e);
    }
});
