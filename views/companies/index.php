<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="text-white">Companies Directory</h1>
    <a href="<?= url('companies/analyze') ?>" class="btn btn-gradient-primary rounded-pill">
        <i class="bi bi-search me-1"></i> Analyze New Company
    </a>
</div>

<div class="row">
    <?php if (empty($companies)): ?>
        <div class="col-12 text-center py-5">
            <div class="glass-card d-inline-block p-5">
                <i class="bi bi-building text-muted" style="font-size: 4rem;"></i>
                <h3 class="mt-3 text-white">No Companies Analyzed</h3>
                <p class="text-muted">Analyze your first target employer to match jobs and generate letters.</p>
                <a href="<?= url('companies/analyze') ?>" class="btn btn-gradient-primary rounded-pill mt-2">
                    Start Analyzing
                </a>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($companies as $company): ?>
            <div class="col-md-4">
                <div class="glass-card hover-effect">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div class="avatar-circle fs-5" style="width: 44px; height: 44px;">
                            <?= strtoupper(substr($company['name'], 0, 1)) ?>
                        </div>
                        <form action="<?= url('companies/' . $company['id'] . '/delete') ?>" method="POST" onsubmit="return confirm('Are you sure you want to delete this company? All associated jobs will be unassigned.');">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-link text-danger p-0" title="Delete Company">
                                <i class="bi bi-trash fs-5"></i>
                            </button>
                        </form>
                    </div>
                    
                    <h4 class="text-white mb-1 text-truncate"><?= e($company['name']) ?></h4>
                    <p class="text-white-50 text-truncate mb-3">
                        <i class="bi bi-globe me-1 text-muted"></i>
                        <a href="<?= e($company['website']) ?>" target="_blank" class="text-muted text-decoration-none hover-white"><?= e($company['website']) ?></a>
                    </p>

                    <div class="bg-black bg-opacity-20 p-3 rounded mb-3" style="font-size: 0.88rem; height: 80px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical;">
                        <?= e($company['about']) ?>
                    </div>

                    <div class="d-flex justify-content-between align-items-center">
                        <span class="badge bg-secondary rounded-pill font-weight-500" style="font-size: 0.75rem;">
                            <?= e(explode(',', $company['keywords'])[0] ?? 'Corporate') ?>
                        </span>
                        <a href="<?= url('companies/' . $company['id']) ?>" class="btn btn-outline-light btn-sm rounded-pill">
                            View Profile <i class="bi bi-arrow-right ms-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
