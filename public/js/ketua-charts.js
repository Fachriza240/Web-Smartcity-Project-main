(function () {
    'use strict';
    document.addEventListener('DOMContentLoaded', function () {
        var source = document.getElementById('ketuaChartData');
        if (!source || !window.Chart) { return; }
        var specs = JSON.parse(source.textContent);
        var charts = [];
        function colors() {
            var css = getComputedStyle(document.documentElement);
            return {
                text: css.getPropertyValue('--adm-text-2').trim() || '#475569',
                border: css.getPropertyValue('--adm-border').trim() || '#e2e8f0',
                rgb: css.getPropertyValue('--adm-primary-rgb').trim() || '76, 141, 201'
            };
        }
        var palette = colors();
        specs.forEach(function (spec) {
            var canvas = document.getElementById(spec.id);
            if (!canvas) { return; }
            charts.push(new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: spec.labels,
                    datasets: [{ label: spec.title, data: spec.values, backgroundColor: 'rgba(' + palette.rgb + ', 0.75)', borderRadius: 5 }]
                },
                options: {
                    indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { beginAtZero: true, ticks: { precision: spec.score ? 2 : 0, color: palette.text }, grid: { color: palette.border } },
                        y: {
                            ticks: {
                                color: palette.text,
                                callback: function (value) {
                                    var label = this.getLabelForValue(value);
                                    var limit = this.chart.width < 420 ? 16 : 32;
                                    return label.length > limit ? label.slice(0, limit - 1) + '…' : label;
                                }
                            },
                            grid: { display: false }
                        }
                    }
                }
            }));
        });
        document.addEventListener('adm:appearance-change', function () {
            var palette = colors();
            charts.forEach(function (chart) {
                chart.options.scales.x.ticks.color = palette.text;
                chart.options.scales.y.ticks.color = palette.text;
                chart.options.scales.x.grid.color = palette.border;
                chart.data.datasets[0].backgroundColor = 'rgba(' + palette.rgb + ', 0.75)';
                chart.update('none');
            });
        });
    });
})();
