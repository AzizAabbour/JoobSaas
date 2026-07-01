<div class="row mb-4">
    <div class="col-md-8">
        <h1 class="text-white">Welcome back, <?= e($_SESSION['username']) ?></h1>
        <p class="text-muted">Here is the current state of your job application pipeline.</p>
    </div>
    <div class="col-md-4 text-md-end">
        <a href="<?= url('jobs/create') ?>" class="btn btn-gradient-primary rounded-pill px-4">
            <i class="bi bi-plus-circle me-1"></i> Add / Import Job
        </a>
    </div>
</div>

<!-- Metrics Cards Row -->
<div class="row mb-4">
    <!-- Total Jobs -->
    <div class="col-md-3 col-sm-6">
        <div class="glass-card hover-effect p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small d-block">Jobs Tracked</span>
                    <span class="stat-value"><?= $stats['total_jobs'] ?></span>
                </div>
                <div class="avatar-circle bg-opacity-20" style="background: rgba(99,102,241,0.15); color: #6366f1;">
                    <i class="bi bi-briefcase fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Ready Apps -->
    <div class="col-md-3 col-sm-6">
        <div class="glass-card hover-effect p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small d-block">Ready to Send</span>
                    <span class="stat-value"><?= $stats['ready_apps'] ?></span>
                </div>
                <div class="avatar-circle bg-opacity-20" style="background: rgba(16,185,129,0.15); color: #10b981;">
                    <i class="bi bi-check2-circle fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Sent Apps -->
    <div class="col-md-3 col-sm-6">
        <div class="glass-card hover-effect p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small d-block">Applications Sent</span>
                    <span class="stat-value"><?= $stats['sent_apps'] ?></span>
                </div>
                <div class="avatar-circle bg-opacity-20" style="background: rgba(6,182,212,0.15); color: #06b6d4;">
                    <i class="bi bi-telegram fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Interviews / Matches -->
    <div class="col-md-3 col-sm-6">
        <div class="glass-card hover-effect p-3 mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <span class="text-muted small d-block">Avg Compatibility</span>
                    <span class="stat-value"><?= $stats['avg_score'] ?>%</span>
                </div>
                <div class="avatar-circle bg-opacity-20" style="background: rgba(236,72,153,0.15); color: #ec4899;">
                    <i class="bi bi-activity fs-4"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Jobs Tracker -->
    <div class="col-lg-8">
        <div class="glass-card mb-4" style="min-height: 400px;">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="text-white mb-0">Recent Job Opportunities</h4>
                <a href="<?= url('jobs') ?>" class="text-gradient-primary text-decoration-none small">View Board <i class="bi bi-arrow-right"></i></a>
            </div>
            
            <div class="table-responsive">
                <table class="table glass-table table-hover mb-0" style="font-size: 0.95rem;">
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
                                    No jobs tracked yet. Import a job to get started.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($recentJobs as $job): ?>
                                <tr>
                                    <td>
                                        <a href="<?= url('jobs/' . $job['id']) ?>" class="text-white text-decoration-none hover-white font-weight-500">
                                            <?= e($job['title']) ?>
                                        </a>
                                    </td>
                                    <td><?= e($job['company_name'] ?: 'Unassigned') ?></td>
                                    <td>
                                        <?php if ($job['match_score'] > 0): ?>
                                            <span class="badge badge-pill <?= get_match_score_badge_class($job['match_score']) ?>"><?= $job['match_score'] ?>%</span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $status = $job['app_status'] ?: 'pending';
                                        $badge = 'bg-secondary';
                                        if ($status === 'sent') $badge = 'bg-info';
                                        if ($status === 'approved') $badge = 'bg-success';
                                        if ($status === 'replied_positive') $badge = 'bg-success';
                                        if ($status === 'replied_negative') $badge = 'bg-danger';
                                        ?>
                                        <span class="badge bg-opacity-75 <?= $badge ?> text-capitalize"><?= str_replace('_', ' ', $status) ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Activity Stream / Logs Timeline -->
    <div class="col-lg-4">
        <div class="glass-card mb-4" style="min-height: 400px;">
            <h4 class="text-white mb-3">Activity Stream</h4>
            
            <div class="activity-timeline">
                <?php if (empty($activityLogs)): ?>
                    <p class="text-muted text-center py-5">No recent actions logged.</p>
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
                            <h6 class="text-white mb-0" style="font-size: 0.9rem;"><?= e($log['message']) ?></h6>
                            <span class="text-muted small" style="font-size: 0.78rem;">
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
