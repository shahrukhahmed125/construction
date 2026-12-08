/**
 * OD Construction — Chart.js Initializers (Vanilla JS)
 * Reads structured JSON from data-* attributes so Blade templates contain no inline scripts.
 */
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Chart === 'undefined') {
        return;
    }

    const cssColor = (name, fallback) => {
        const value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
        return value || fallback;
    };

    const readThemeColors = () => ({
        borderColor: cssColor('--od-border', '#e6eaf3'),
        surfaceColor: cssColor('--od-bg-surface', '#ffffff'),
        mutedColor: cssColor('--od-text-muted', '#7b849a'),
        mainColor: cssColor('--od-text-main', '#202a44'),
    });

    const tooltipOptions = (colors) => ({
        backgroundColor: colors.surfaceColor,
        borderColor: colors.borderColor,
        borderWidth: 1,
        titleColor: colors.mainColor,
        bodyColor: colors.mutedColor,
        padding: 10,
        cornerRadius: 10,
        displayColors: true,
        boxPadding: 4,
    });

    const legendOptions = (colors) => ({
        position: 'bottom',
        labels: {
            boxWidth: 12,
            boxHeight: 12,
            usePointStyle: true,
            pointStyle: 'circle',
            color: colors.mutedColor,
            padding: 18,
        },
    });

    let themeColors = readThemeColors();
    Chart.defaults.font.family = "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif";
    Chart.defaults.color = themeColors.mutedColor;
    Chart.defaults.borderColor = themeColors.borderColor;

    const charts = [];

    document.querySelectorAll('canvas[data-chart-type]').forEach((canvas) => {
        const type = canvas.getAttribute('data-chart-type');
        const raw = canvas.getAttribute('data-chart-payload');
        if (!raw) {
            return;
        }

        let payload;
        try {
            payload = JSON.parse(raw);
        } catch {
            return;
        }

        if (type === 'bar-line') {
            const chart = new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: payload.labels || [],
                    datasets: payload.datasets || [],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: legendOptions(themeColors),
                        tooltip: tooltipOptions(themeColors),
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            border: { display: false },
                            ticks: { color: themeColors.mutedColor },
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: themeColors.borderColor, drawBorder: false },
                            border: { display: false },
                            ticks: { color: themeColors.mutedColor, padding: 8 },
                        },
                    },
                    barPercentage: 0.68,
                    categoryPercentage: 0.76,
                    maxBarThickness: 38,
                },
            });
            charts.push({ chart, type });
        } else if (type === 'doughnut') {
            const chart = new Chart(canvas, {
                type: 'doughnut',
                data: {
                    labels: payload.labels || [],
                    datasets: [{
                        data: payload.values || [],
                        backgroundColor: payload.colors || ['#4f46e5', '#06b6d4', '#a855f7', '#14b8a6'],
                        borderColor: themeColors.surfaceColor,
                        borderWidth: 3,
                        hoverOffset: 8,
                        borderRadius: 6,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    layout: {
                        padding: 4,
                    },
                    plugins: {
                        legend: legendOptions(themeColors),
                        tooltip: tooltipOptions(themeColors),
                    },
                },
            });
            charts.push({ chart, type });
        }
    });

    document.addEventListener('od:theme-change', () => {
        themeColors = readThemeColors();
        Chart.defaults.color = themeColors.mutedColor;
        Chart.defaults.borderColor = themeColors.borderColor;

        charts.forEach(({ chart, type }) => {
            chart.options.plugins.legend = legendOptions(themeColors);
            chart.options.plugins.tooltip = tooltipOptions(themeColors);

            if (type === 'bar-line') {
                chart.options.scales.x.ticks.color = themeColors.mutedColor;
                chart.options.scales.y.grid.color = themeColors.borderColor;
                chart.options.scales.y.ticks.color = themeColors.mutedColor;
            } else if (type === 'doughnut') {
                chart.data.datasets[0].borderColor = themeColors.surfaceColor;
            }

            chart.update('none');
        });
    });
});
