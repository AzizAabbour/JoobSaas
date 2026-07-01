<div class="page-header d-flex justify-content-between align-items-center">
    <div>
        <h1>Dashboard</h1>
        <p>Welcome back, <?= e($user['name'] ?? '') ?>. Here's your pipeline overview.</p>
    </div>
    <div>
        <a href="<?= url('jobs/create') ?>" class="btn btn-gradient-primary">
            <i class="bi bi-plus me-1"></i> Add Job
        </a>
    </div>
</div>

<!-- Metrics Cards -->
<div class="row mb-4">
    <div class="col-md-3 col-sm-6">
        <div class="glass-card hover-effect">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small mb-1">Jobs Tracked</div>
                    <div class="stat-value"><?= $stats['total_jobs'] ?></div>
                </div>
                <div class="stat-icon" style="background: var(--accent-light); color: var(--accent);">
                    <i class="bi bi-briefcase"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6">
        <div class="glass-card hover-effect">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small mb-1">Ready to Send</div>
                    <div class="stat-value"><?= $stats['ready_apps'] ?></div>
                </div>
                <div class="stat-icon" style="background: var(--success-bg); color: var(--success);">
                    <i class="bi bi-check2-circle"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6">
        <div class="glass-card hover-effect">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small mb-1">Applications Sent</div>
                    <div class="stat-value"><?= $stats['sent_apps'] ?></div>
                </div>
                <div class="stat-icon" style="background: var(--info-bg); color: var(--info);">
                    <i class="bi bi-send"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6">
        <div class="glass-card hover-effect">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="text-muted small mb-1">Avg Match</div>
                    <div class="stat-value"><?= $stats['avg_score'] ?>%</div>
                </div>
                <div class="stat-icon" style="background: var(--warning-bg); color: var(--warning);">
                    <i class="bi bi-graph-up"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Jobs -->
    <div class="col-lg-8">
        <div class="glass-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="mb-0">Recent Jobs</h4>
                <a href="<?= url('jobs') ?>" class="small">View all <i class="bi bi-arrow-right"></i></a>
            </div>
            
            <div class="table-responsive">
                <table class="table glass-table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Job Title</th>
                            <th>Company</th>
                            <th>Score</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentJobs)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-muted py-5">
                                    <i class="bi bi-inbox d-block mb-2" style="font-size:1.5rem; opacity:0.4;"></i>
                                    No jobs tracked yet. Import a job to get started.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentJobs as $job): ?>
                                <tr>
                                    <td>
                                        <a href="<?= url('jobs/' . $job['id']) ?>" class="text-decoration-none" style="color:var(--text-primary); font-weight:500;">
                                            <?= e($job['title']) ?>
                                        </a>
                                    </td>
                                    <td><?= e($job['company_name'] ?: '—') ?></td>
                                    <td>
                                        <?php if ($job['match_score'] > 0): ?>
                                            <span class="badge <?= $job['match_score'] >= 80 ? 'bg-success' : ($job['match_score'] >= 50 ? 'bg-warning' : 'bg-secondary') ?>"><?= $job['match_score'] ?>%</span>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $status = $job['app_status'] ?: 'new';
                                        $badge = 'bg-secondary';
                                        if ($status === 'sent') $badge = 'bg-info';
                                        if ($status === 'approved') $badge = 'bg-success';
                                        if ($status === 'replied_positive') $badge = 'bg-success';
                                        if ($status === 'replied_negative') $badge = 'bg-danger';
                                        ?>
                                        <span class="badge <?= $badge ?>"><?= str_replace('_', ' ', $status) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Activity Stream -->
    <div class="col-lg-4">
        <div class="glass-card">
            <h4 class="mb-3">Activity</h4>
            
            <div class="activity-timeline">
                <?php if (empty($activityLogs)): ?>
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-clock-history d-block mb-2" style="font-size:1.5rem; opacity:0.4;"></i>
                        <p class="small mb-0">No recent activity</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($activityLogs as $log): ?>
                        <?php 
                        $markerClass = 'info';
                        if ($log['level'] === 'ERROR' || $log['level'] === 'CRITICAL') $markerClass = 'danger';
                        if ($log['level'] === 'WARNING') $markerClass = 'warning';
                        if (strpos($log['message'], 'successfully') !== false || strpos($log['message'], 'sent') !== false) $markerClass = 'success';
                        ?>
                        <div class="timeline-item">
                            <div class="timeline-marker <?= $markerClass ?>"></div>
                            <div style="font-size: 13px; font-weight: 500; color: var(--text-primary);"><?= e($log['message']) ?></div>
                            <span class="text-muted" style="font-size: 11px;">
                                <i class="bi bi-clock me-1"></i>
                                <?= date('h:i A, M j', strtotime($log['created_at'])) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
