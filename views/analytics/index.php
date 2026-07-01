<?php
// Prepare status data
$statusLabels = [];
$statusCounts = [];
foreach ($statusDist as $item) {
    $statusLabels[] = str_replace('_', ' ', ucfirst($item['status']));
    $statusCounts[] = (int)$item['count'];
}

// Prepare score data
$scoreLabels = ['Low (<50%)', 'Medium (50-79%)', 'High (>=80%)'];
$scoreCounts = [
    (int)($scoreDist['low'] ?? 0),
    (int)($scoreDist['mid'] ?? 0),
    (int)($scoreDist['high'] ?? 0)
];

// Prepare history data
$historyLabels = [];
$historyCounts = [];
foreach ($historyData as $item) {
    $historyLabels[] = date('M j', strtotime($item['date']));
    $historyCounts[] = (int)$item['count'];
}
?>

<div class="row mb-4">
    <div class="col-12">
        <h1 class="text-white">Analytics Dashboard</h1>
        <p class="text-muted">Visual representation of your applications funnel, match distribution, and sending histories.</p>
    </div>
</div>

<div class="row">
    <!-- Status Distribution -->
    <div class="col-md-6 mb-4">
        <div class="glass-card" style="height: 450px;">
            <h4 class="text-white mb-3">Application Pipeline Status</h4>
            <?php if (empty($statusCounts)): ?>
                <div class="text-center py-5 text-muted mt-5">
                    <i class="bi bi-pie-chart fs-1 mb-2"></i>
                    <p>No application status data recorded.</p>
                </div>
            <?php else: ?>
                <div style="height: 320px; position: relative;">
                    <canvas id="statusChart"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Match Score Categories -->
    <div class="col-md-6 mb-4">
        <div class="glass-card" style="height: 450px;">
            <h4 class="text-white mb-3">Compatibility Score Distribution</h4>
            <?php if (array_sum($scoreCounts) == 0): ?>
                <div class="text-center py-5 text-muted mt-5">
                    <i class="bi bi-bar-chart fs-1 mb-2"></i>
                    <p>No compatibility matches recorded yet.</p>
                </div>
            <?php else: ?>
                <div style="height: 320px; position: relative;">
                    <canvas id="scoreChart"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Sending Trend (Last 7 Days) -->
    <div class="col-12 mb-4">
        <div class="glass-card" style="height: 400px;">
            <h4 class="text-white mb-3">Applications Dispatched (Last 7 Days)</h4>
            <?php if (empty($historyCounts)): ?>
                <div class="text-center py-5 text-muted mt-4">
                    <i class="bi bi-activity fs-1 mb-2"></i>
                    <p>No emails dispatched recently.</p>
                </div>
            <?php else: ?>
                <div style="height: 270px; position: relative;">
                    <canvas id="historyChart"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    // Shared styling config for charts in dark mode
    const textMainColor = '#f3f4f6';
    const gridColor = 'rgba(255, 255, 255, 0.08)';

    // 1. Status Chart
    const statusCtx = document.getElementById('statusChart');
    if (statusCtx) {
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($statusLabels) ?>,
                datasets: [{
                    data: <?= json_encode($statusCounts) ?>,
                    backgroundColor: [
                        'rgba(99, 102, 241, 0.7)',  // Indigo
                        'rgba(16, 185, 129, 0.7)',  // Green
                        'rgba(6, 182, 212, 0.7)',   // Cyan
                        'rgba(239, 68, 68, 0.7)',   // Red
                        'rgba(245, 158, 11, 0.7)',  // Yellow
                        'rgba(156, 163, 175, 0.7)'  // Grey
                    ],
                    borderColor: 'rgba(255, 255, 255, 0.1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                        labels: {
                            color: textMainColor,
                            font: { family: 'Inter' }
                        }
                    }
                }
            }
        });
    }

    // 2. Compatibility Score Chart
    const scoreCtx = document.getElementById('scoreChart');
    if (scoreCtx) {
        new Chart(scoreCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($scoreLabels) ?>,
                datasets: [{
                    label: 'Applications',
                    data: <?= json_encode($scoreCounts) ?>,
                    backgroundColor: [
                        'rgba(239, 68, 68, 0.65)',   // Red
                        'rgba(245, 158, 11, 0.65)',  // Yellow
                        'rgba(16, 185, 129, 0.65)'   // Green
                    ],
                    borderColor: 'rgba(255, 255, 255, 0.1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        grid: { color: gridColor },
                        ticks: { color: textMainColor, font: { family: 'Inter' } }
                    },
                    y: {
                        grid: { color: gridColor },
                        ticks: { color: textMainColor, font: { family: 'Inter' }, precision: 0 }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }

    // 3. Dispatching History Chart
    const historyCtx = document.getElementById('historyChart');
    if (historyCtx) {
        new Chart(historyCtx, {
            type: 'line',
            data: {
                labels: <?= json_encode($historyLabels) ?>,
                datasets: [{
                    label: 'Emails Sent',
                    data: <?= json_encode($historyCounts) ?>,
                    borderColor: '#a855f7',
                    backgroundColor: 'rgba(168, 85, 247, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        grid: { color: gridColor },
                        ticks: { color: textMainColor, font: { family: 'Inter' } }
                    },
                    y: {
                        grid: { color: gridColor },
                        ticks: { color: textMainColor, font: { family: 'Inter' }, precision: 0 }
                    }
                },
                plugins: {
                    legend: { display: false }
                }
            }
        });
    }
});
</script>
