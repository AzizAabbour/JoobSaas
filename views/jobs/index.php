<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="text-white">Jobs Board</h1>
    <a href="<?= url('jobs/create') ?>" class="btn btn-gradient-primary rounded-pill">
        <i class="bi bi-plus-circle me-1"></i> Add / Import Job
    </a>
</div>

<div class="glass-card">
    <div class="table-responsive">
        <table class="table glass-table table-hover mb-0">
            <thead>
                <tr>
                    <th>Job Title</th>
                    <th>Company</th>
                    <th>Source</th>
                    <th>Match Score</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($jobs)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            <i class="bi bi-briefcase text-muted d-block fs-2 mb-2"></i>
                            No jobs added yet. Click "Add / Import Job" to start.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($jobs as $job): ?>
                        <tr>
                            <td>
                                <a href="<?= url('jobs/' . $job['id']) ?>" class="text-white text-decoration-none hover-white font-weight-500">
                                    <?= e($job['title']) ?>
                                </a>
                            </td>
                            <td>
                                <?php if (!empty($job['company_name'])): ?>
                                    <span class="text-white-50"><?= e($job['company_name']) ?></span>
                                <?php else: ?>
                                    <span class="text-muted italic">Unassigned</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-black bg-opacity-35 text-white-50 border border-secondary border-opacity-50">
                                    <?= e($job['source'] ?: 'Manual') ?>
                                </span>
                            </td>
                            <td>
                                <?php if (isset($apps[$job['id']]['score'])): ?>
                                    <?php $score = $apps[$job['id']]['score']; ?>
                                    <?php if ($score > 0): ?>
                                        <span class="badge badge-pill <?= get_match_score_badge_class($score) ?>"><?= $score ?>% Match</span>
                                    <?php else: ?>
                                        <span class="text-muted">Not calculated</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted">Not calculated</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (isset($apps[$job['id']]['status'])): ?>
                                    <?php 
                                    $status = $apps[$job['id']]['status'];
                                    $badge = 'bg-secondary';
                                    if ($status === 'sent') $badge = 'bg-info';
                                    if ($status === 'approved') $badge = 'bg-success';
                                    if ($status === 'replied_positive') $badge = 'bg-success';
                                    if ($status === 'replied_negative') $badge = 'bg-danger';
                                    ?>
                                    <span class="badge bg-opacity-75 <?= $badge ?> text-capitalize"><?= str_replace('_', ' ', $status) ?></span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <a href="<?= url('jobs/' . $job['id']) ?>" class="btn btn-outline-light btn-xs rounded-pill" title="View details" style="font-size: 0.8rem; padding: 0.2rem 0.6rem;">
                                        <i class="bi bi-eye"></i> View
                                    </a>
                                    
                                    <form action="<?= url('jobs/' . $job['id'] . '/delete') ?>" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this job?');">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-danger btn-xs rounded-pill" title="Delete job" style="font-size: 0.8rem; padding: 0.2rem 0.6rem;">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
