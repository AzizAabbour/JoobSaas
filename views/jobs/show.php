<?php
$skillsArray = json_decode($job['skills'] ?? '[]', true);
?>

<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('jobs') ?>" class="text-muted text-decoration-none">Jobs</a></li>
                <li class="breadcrumb-item active text-white" aria-current="page"><?= e($job['title']) ?></li>
            </ol>
        </nav>
        
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <h1 class="text-white mb-1"><?= e($job['title']) ?></h1>
                <p class="text-white-50 mb-0">
                    <?php if (!empty($job['company_name'])): ?>
                        Company: <a href="<?= url('companies/' . $job['company_id']) ?>" class="text-gradient-primary text-decoration-none font-weight-500"><?= e($job['company_name']) ?></a>
                    <?php else: ?>
                        <span class="text-muted italic">Unassigned Company</span>
                    <?php endif; ?>
                    <?php if (!empty($job['url'])): ?>
                        | <a href="<?= e($job['url']) ?>" target="_blank" class="text-muted text-decoration-none"><i class="bi bi-box-arrow-up-right me-1"></i>View Posting</a>
                    <?php endif; ?>
                </p>
            </div>
            
            <div id="application-status-badge">
                <?php if ($application && $application['match_score'] > 0): ?>
                    <span class="badge badge-pill fs-5 <?= get_match_score_badge_class($application['match_score']) ?> me-2"><?= $application['match_score'] ?>% Match</span>
                <?php endif; ?>
                <?php if ($application): ?>
                    <?php 
                    $status = $application['status'];
                    $badge = 'bg-secondary';
                    if ($status === 'sent') $badge = 'bg-info';
                    if ($status === 'approved') $badge = 'bg-success';
                    if ($status === 'replied_positive') $badge = 'bg-success';
                    if ($status === 'replied_negative') $badge = 'bg-danger';
                    ?>
                    <span class="badge bg-opacity-75 fs-5 <?= $badge ?> text-capitalize"><?= str_replace('_', ' ', $status) ?></span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Left Column: Description & AI Analysis -->
    <div class="col-lg-8">
        <!-- Tabs Nav -->
        <ul class="nav nav-tabs border-secondary mb-3" id="jobTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active text-white border-0 bg-transparent px-3 py-2" id="desc-tab" data-bs-toggle="tab" data-bs-target="#desc-tab-pane" type="button" role="tab" aria-controls="desc-tab-pane" aria-selected="true">
                    <i class="bi bi-file-text me-1"></i> Job Description
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link text-white border-0 bg-transparent px-3 py-2" id="ai-tab" data-bs-toggle="tab" data-bs-target="#ai-tab-pane" type="button" role="tab" aria-controls="ai-tab-pane" aria-selected="false">
                    <i class="bi bi-cpu me-1"></i> AI Requirement Analysis
                </button>
            </li>
        </ul>

        <!-- Tab Content -->
        <div class="tab-content" id="jobTabContent">
            <!-- Job Description Tab -->
            <div class="tab-pane fade show active" id="desc-tab-pane" role="tabpanel" aria-labelledby="desc-tab" tabindex="0">
                <div class="glass-card">
                    <div style="white-space: pre-wrap; line-height: 1.6; font-size: 0.95rem;" class="text-white-50">
                        <?= e($job['description']) ?>
                    </div>
                </div>
            </div>

            <!-- AI Requirement Analysis Tab -->
            <div class="tab-pane fade" id="ai-tab-pane" role="tabpanel" aria-labelledby="ai-tab" tabindex="0">
                <div class="glass-card">
                    <div id="ai-empty-state" class="<?= empty($job['skills']) ? '' : 'd-none' ?> text-center py-4">
                        <i class="bi bi-robot text-muted fs-1 mb-2"></i>
                        <h5 class="text-white">Requirements Not Analyzed</h5>
                        <p class="text-muted">Click the "Analyze with AI" button in the operations panel to extract requirements.</p>
                    </div>

                    <div id="ai-content-state" class="<?= empty($job['skills']) ? 'd-none' : '' ?>">
                        <div class="mb-4">
                            <label class="text-muted d-block small mb-2">Core Skills & Competencies</label>
                            <div id="job-skills-tags" class="d-flex flex-wrap gap-1.5">
                                <?php foreach ($skillsArray as $skill): ?>
                                    <span class="badge bg-black bg-opacity-35 text-white border border-secondary border-opacity-50"><?= e($skill) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="text-muted d-block small">Experience Level</label>
                                <span id="job-experience-text" class="text-white font-weight-500"><?= e($job['experience'] ?: 'Not extracted') ?></span>
                            </div>
                            <div class="col-md-6">
                                <label class="text-muted d-block small">Education Level</label>
                                <span id="job-education-text" class="text-white font-weight-500"><?= e($job['education'] ?: 'Not extracted') ?></span>
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="text-muted d-block small">Required Languages</label>
                                <span id="job-languages-text" class="text-white font-weight-500"><?= e($job['languages'] ?: 'Not extracted') ?></span>
                            </div>
                            <div class="col-md-6">
                                <label class="text-muted d-block small">Keywords</label>
                                <span id="job-keywords-text" class="text-white font-weight-500"><?= e($job['keywords'] ?: 'Not extracted') ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Match Score Breakdown Card -->
        <?php if ($application && !empty($application['match_explanation'])): ?>
            <div class="glass-card mt-3 border-info border-opacity-25" id="match-score-breakdown">
                <h4 class="text-white mb-3"><i class="bi bi-bar-chart-fill text-info me-2"></i>AI Compatibility Breakdown</h4>
                <div class="bg-black bg-opacity-20 p-3 rounded">
                    <p class="text-white-50 mb-0" id="match-explanation-text"><?= e($application['match_explanation']) ?></p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Right Column: Operations Panel -->
    <div class="col-lg-4">
        <!-- AI Operations Box -->
        <div class="glass-card">
            <h5 class="text-white mb-3"><i class="bi bi-cpu text-gradient-primary me-2"></i>AI Operations Panel</h5>
            <p class="text-muted small">Work through the steps sequentially to prepare and send your job application.</p>

            <button id="btn-analyze-job" class="btn btn-outline-light w-100 rounded-pill mb-3 border-secondary hover-white">
                <i class="bi bi-robot me-1"></i> 1. Analyze with AI
            </button>

            <button id="btn-match-score" class="btn btn-outline-light w-100 rounded-pill mb-3 border-secondary hover-white <?= empty($job['skills']) ? 'disabled' : '' ?>">
                <i class="bi bi-pie-chart me-1"></i> 2. Calculate Match
            </button>

            <!-- Letter & Application Generator Form -->
            <form action="<?= url('jobs/' . $job['id'] . '/generate-letter') ?>" method="POST" id="form-letter-generator">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-gradient-primary w-100 rounded-pill <?= ($application && $application['match_score'] > 0) ? '' : 'disabled' ?>" id="btn-generate-letter">
                    <i class="bi bi-envelope-paper me-1"></i> 3. Generate Application
                </button>
            </form>

            <!-- Operation Progress Spinner -->
            <div id="op-spinner" class="text-center mt-3 d-none">
                <div class="spinner-border spinner-border-sm text-light me-1" role="status"></div>
                <span class="text-muted small" id="op-spinner-text">Processing...</span>
            </div>
        </div>

        <!-- Meta Context Box -->
        <div class="glass-card">
            <h5 class="text-white mb-2">Job Context</h5>
            <div class="mb-2">
                <small class="text-muted d-block">Source</small>
                <span class="badge bg-black bg-opacity-35 text-white-50 border border-secondary border-opacity-50"><?= e($job['source']) ?></span>
            </div>
            <div class="mb-2">
                <small class="text-muted d-block">Created On</small>
                <span class="text-white-50 small"><?= date('F j, Y, g:i a', strtotime($job['created_at'])) ?></span>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const btnAnalyze = document.getElementById('btn-analyze-job');
    const btnMatch = document.getElementById('btn-match-score');
    const btnGenLetter = document.getElementById('btn-generate-letter');
    const spinner = document.getElementById('op-spinner');
    const spinnerText = document.getElementById('op-spinner-text');

    // 1. Analyze Job Action
    btnAnalyze.addEventListener('click', async () => {
        btnAnalyze.classList.add('disabled');
        spinner.classList.remove('d-none');
        spinnerText.textContent = "Analyzing description requirements...";

        try {
            const res = await apiRequest('<?= url('jobs/' . $job['id'] . '/analyze') ?>', 'POST');
            if (res.success) {
                // Update tabs tags & texts dynamically
                document.getElementById('ai-empty-state').classList.add('d-none');
                document.getElementById('ai-content-state').classList.remove('d-none');

                // Bind skills
                const tagsContainer = document.getElementById('job-skills-tags');
                tagsContainer.innerHTML = '';
                res.data.skills.forEach(skill => {
                    tagsContainer.insertAdjacentHTML('beforeend', `<span class="badge bg-black bg-opacity-35 text-white border border-secondary border-opacity-50">${skill}</span>`);
                });

                document.getElementById('job-experience-text').textContent = res.data.experience;
                document.getElementById('job-education-text').textContent = res.data.education;
                document.getElementById('job-languages-text').textContent = res.data.languages;
                document.getElementById('job-keywords-text').textContent = res.data.keywords;

                // Unlock step 2
                btnMatch.classList.remove('disabled');
                
                alert('Job description analyzed successfully! Requirement criteria extracted.');
            } else {
                alert('Analysis failed: ' + res.message);
            }
        } catch (err) {
            alert('Analysis failed: ' + err.message);
        } finally {
            btnAnalyze.classList.remove('disabled');
            spinner.classList.add('d-none');
        }
    });

    // 2. Match Score Action
    btnMatch.addEventListener('click', async () => {
        btnMatch.classList.add('disabled');
        spinner.classList.remove('d-none');
        spinnerText.textContent = "Matching CV against job profile...";

        try {
            const res = await apiRequest('<?= url('jobs/' . $job['id'] . '/match') ?>', 'POST');
            if (res.success) {
                // Update match score layout
                const badgeContainer = document.getElementById('application-status-badge');
                
                // Remove existing score badge if any
                const oldScoreBadge = badgeContainer.querySelector('.get_match_score_badge_class');
                
                let badgeClass = 'bg-danger';
                if (res.score >= 80) badgeClass = 'bg-success';
                else if (res.score >= 50) badgeClass = 'bg-warning text-dark';

                // Insert/Replace badge
                badgeContainer.innerHTML = `<span class="badge badge-pill fs-5 ${badgeClass} me-2">${res.score}% Match</span>` + badgeContainer.innerHTML;

                // Insert breakdown box or update
                let breakdownBox = document.getElementById('match-score-breakdown');
                if (!breakdownBox) {
                    const rowContent = document.querySelector('.tab-content').parentNode;
                    rowContent.insertAdjacentHTML('beforeend', `
                        <div class="glass-card mt-3 border-info border-opacity-25" id="match-score-breakdown">
                            <h4 class="text-white mb-3"><i class="bi bi-bar-chart-fill text-info me-2"></i>AI Compatibility Breakdown</h4>
                            <div class="bg-black bg-opacity-20 p-3 rounded">
                                <p class="text-white-50 mb-0" id="match-explanation-text">${res.explanation}</p>
                            </div>
                        </div>
                    `);
                } else {
                    document.getElementById('match-explanation-text').textContent = res.explanation;
                }

                // Unlock step 3
                btnGenLetter.classList.remove('disabled');

                alert('Match score calculated! Review breakdown at the bottom of the page.');
            } else {
                alert('Matching failed: ' + res.message);
            }
        } catch (err) {
            alert('Matching failed: ' + err.message);
        } finally {
            btnMatch.classList.remove('disabled');
            spinner.classList.add('d-none');
        }
    });
});
</script>
