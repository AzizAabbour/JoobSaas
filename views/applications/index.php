<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="text-white">Applications Queue</h1>
    
    <!-- Send All Batch Option -->
    <form action="<?= url('applications/send-all') ?>" method="POST" onsubmit="return confirm('Are you sure you want to send all approved applications? This will sleep between sends as configured.');">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-gradient-secondary rounded-pill">
            <i class="bi bi-send-fill me-1"></i> Send All Approved
        </button>
    </form>
</div>

<div class="glass-card">
    <div class="table-responsive">
        <table class="table glass-table table-hover mb-0">
            <thead>
                <tr>
                    <th>Position / Job</th>
                    <th>Company</th>
                    <th>Match</th>
                    <th>Status</th>
                    <th>Last Update</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($applications)): ?>
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-envelope-paper text-muted d-block fs-1 mb-2"></i>
                            No applications generated yet. Analyze a job to generate a draft.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($applications as $app): ?>
                        <tr>
                            <td>
                                <a href="<?= url('applications/' . $app['id']) ?>" class="text-white text-decoration-none hover-white font-weight-500">
                                    <?= e($app['job_title']) ?>
                                </a>
                            </td>
                            <td><?= e($app['company_name'] ?: 'Unassigned') ?></td>
                            <td>
                                <?php if ($app['match_score'] > 0): ?>
                                    <span class="badge badge-pill <?= get_match_score_badge_class($app['match_score']) ?>"><?= $app['match_score'] ?>%</span>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                $status = $app['status'];
                                $badge = 'bg-secondary';
                                if ($status === 'sent') $badge = 'bg-info';
                                if ($status === 'approved') $badge = 'bg-success';
                                if ($status === 'replied_positive') $badge = 'bg-success';
                                if ($status === 'replied_negative') $badge = 'bg-danger';
                                if ($status === 'failed') $badge = 'bg-danger';
                                ?>
                                <span class="badge bg-opacity-75 <?= $badge ?> text-capitalize"><?= str_replace('_', ' ', $status) ?></span>
                            </td>
                            <td>
                                <span class="text-white-50 small">
                                    <?= date('M j, Y', strtotime($app['updated_at'])) ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="<?= url('applications/' . $app['id']) ?>" class="btn btn-outline-light btn-xs rounded-pill" style="font-size: 0.8rem; padding: 0.2rem 0.6rem;">
                                    Review <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
