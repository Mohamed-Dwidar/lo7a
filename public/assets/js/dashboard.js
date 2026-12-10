/*
 * Admin dashboard: the info tooltips of the cards, and the charts (not for today): canvas[data-dashboard-chart="orders|collected"], one bar a day, numbers and texts from
 * <script type="application/json" id="dashboard-days">. Needs Chart.js (local copy, vendor/chartjs) and custom.js.
 */
(function () {
    document.querySelectorAll('.dash-card__info[data-bs-toggle="tooltip"]').forEach(function (button) {
        new bootstrap.Tooltip(button, { container: "body" });
    });

    var source = document.getElementById("dashboard-days");
    if (!source || !window.Chart) return;

    var days = JSON.parse(source.textContent);
    var css = getComputedStyle(document.body);
    var color = function (name, fallback) { return css.getPropertyValue(name).trim() || fallback; };
    var rtl = document.documentElement.dir === "rtl";

    Chart.defaults.font.family = css.fontFamily;
    Chart.defaults.color = color("--bs-secondary-color", "#5b6b79");

    document.querySelectorAll("canvas[data-dashboard-chart]").forEach(function (canvas) {
        var series = canvas.dataset.dashboardChart;
        new Chart(canvas, {
            type: "bar",
            data: {
                labels: days.map(function (day) { return day.label; }),
                datasets: [{
                    data: days.map(function (day) { return day[series]; }),
                    backgroundColor: color("--lo7a-accent", "#c2410c"),
                    hoverBackgroundColor: color("--lo7a-dark", "#15181a"),
                    borderRadius: 4,   // the end only (a day with more refunds than payments goes below zero)
                    maxBarThickness: 24,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                animation: false,
                // the whole day's column answers, not only its bar
                interaction: { mode: "index", intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        rtl: rtl,
                        displayColors: false,
                        callbacks: {
                            title: function (items) { return days[items[0].dataIndex].date; },
                            label: function (item) { return days[item.dataIndex][series + "_text"]; },
                        },
                    },
                },
                scales: {
                    x: { reverse: rtl, grid: { display: false }, ticks: { maxRotation: 0, autoSkipPadding: 12 } },
                    y: {
                        position: rtl ? "right" : "left",
                        beginAtZero: true,
                        // no bars at all: still a readable axis
                        suggestedMax: series === "orders" ? 4 : 100,
                        border: { display: false },
                        grid: { color: color("--bs-border-color", "#e7eaee") },
                        ticks: { precision: 0, maxTicksLimit: 5 },
                    },
                },
            },
        });
    });
})();
