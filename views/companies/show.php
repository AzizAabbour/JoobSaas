<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('companies') ?>" class="text-muted text-decoration-none">Companies</a></li>
                <li class="breadcrumb-item active text-white" aria-current="page"><?= e($company['name']) ?></li>
            </ol>
        </nav>
        
        <div class="d-flex justify-content-between align-items-center">
            <h1 class="text-white mb-0"><?= e($company['name']) ?></h1>
            <a href="<?= e($company['website']) ?>" target="_blank" class="btn btn-outline-light rounded-pill border-secondary">
                Visit Website <i class="bi bi-box-arrow-up-right ms-1"></i>
            </a>
        </div>
    </div>
</div>

<div class="row">
    <!-- Left Column: Details -->
    <div class="col-lg-8">
        <!-- About -->
        <div class="glass-card">
            <h4 class="text-white mb-3"><i class="bi bi-info-circle text-gradient-primary me-2"></i>About Company</h4>
            <p class="text-white-50" style="line-height: 1.6; white-space: pre-wrap;"><?= e($company['about']) ?></p>
        </div>

        <!-- Services -->
        <div class="glass-card">
            <h4 class="text-white mb-3"><i class="bi bi-award text-gradient-secondary me-2"></i>Services & Products</h4>
            <p class="text-white-50" style="line-height: 1.6; white-space: pre-wrap;"><?= e($company['services']) ?></p>
        </div>

        <!-- Values -->
        <div class="glass-card">
            <h4 class="text-white mb-3"><i class="bi bi-heart-fill text-danger me-2"></i>Mission & Values</h4>
            <p class="text-white-50" style="line-height: 1.6; white-space: pre-wrap;"><?= e($company['values_list']) ?></p>
        </div>
    </div>

    <!-- Right Column: Meta Info & Jobs -->
    <div class="col-lg-4">
        <!-- Contact & Keywords -->
        <div class="glass-card">
            <h5 class="text-white mb-3">Company Metadata</h5>
            
            <div class="mb-3">
                <label class="text-muted d-block small">Contact Reference</label>
                <span class="text-white">
                    <i class="bi bi-envelope me-1 text-muted"></i>
                    <?= !empty($company['contact_info']) ? e($company['contact_info']) : 'Not extracted' ?>
                </span>
            </div>

            <div class="mb-3">
                <label class="text-muted d-block small">Careers Context</label>
                <p class="text-white-50 small mb-0"><?= !empty($company['careers']) ? e($company['careers']) : 'No career details available.' ?></p>
            </div>

            <div>
                <label class="text-muted d-block small mb-1">Keywords</label>
                <div class="d-flex flex-wrap gap-1">
                    <?php 
                    $keywords = array_filter(array_map('trim', explode(',', $company['keywords'])));
                    foreach ($keywords as $kw): 
                    ?>
                        <span class="badge bg-black bg-opacity-35 text-white-50 border border-secondary border-opacity-50"><?= e($kw) ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Associated Jobs -->
        <div class="glass-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="text-white mb-0">Jobs at <?= e($company['name']) ?></h5>
                <a href="<?= url('jobs/create?company_id=' . $company['id']) ?>" class="btn btn-outline-light btn-xs rounded-pill" style="font-size: 0.75rem; padding: 0.25rem 0.5rem;">
                    <i class="bi bi-plus-lg"></i> Add
                </a>
            </div>

            <?php if (empty($jobs)): ?>
                <p class="text-muted text-center py-4 bg-black bg-opacity-15 rounded mb-0">No jobs recorded for this company.</p>
            <?php else: ?>
                <div class="list-group list-group-flush bg-transparent">
                    <?php foreach ($jobs as $job): ?>
                        <a href="<?= url('jobs/' . $job['id']) ?>" class="list-group-item bg-transparent text-white border-secondary-subtle px-0 py-2 hover-white text-decoration-none d-flex justify-content-between align-items-center">
                            <span class="text-truncate me-2"><?= e($job['title']) ?></span>
                            <i class="bi bi-chevron-right text-muted" style="font-size: 0.8rem;"></i>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
