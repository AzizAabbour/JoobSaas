<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('jobs') ?>" class="text-muted text-decoration-none">Jobs</a></li>
                <li class="breadcrumb-item active text-white" aria-current="page">Add Job</li>
            </ol>
        </nav>
        <h1 class="text-white">Add or Import a Job</h1>
        <p class="text-muted">Analyze requirements and prepare a custom application draft.</p>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="glass-card">
            <h4 class="text-white mb-4"><i class="bi bi-briefcase text-gradient-primary me-2"></i>Job Information</h4>
            
            <form action="<?= url('jobs/create') ?>" method="POST" id="job-form">
                <?= csrf_field() ?>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="title" class="form-label text-white-50">Job Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control glass-input" id="title" name="title" placeholder="e.g. Technicien QHSE" required autofocus>
                    </div>
                    <div class="col-md-6">
                        <label for="company_id" class="form-label text-white-50">Target Company</label>
                        <select class="form-select glass-input" id="company_id" name="company_id">
                            <option value="">-- Select Company (Optional) --</option>
                            <?php foreach ($companies as $company): ?>
                                <option value="<?= $company['id'] ?>" <?= $selectedCompanyId === $company['id'] ? 'selected' : '' ?>><?= e($company['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Analyze the company first to link profiles.</small>
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label for="url" class="form-label text-white-50">Job URL / Link</label>
                        <input type="url" class="form-control glass-input" id="url" name="url" placeholder="https://linkedin.com/jobs/view/...">
                    </div>
                    <div class="col-md-6">
                        <label for="source" class="form-label text-white-50">Source Platform</label>
                        <input type="text" class="form-control glass-input" id="source" name="source" placeholder="e.g. LinkedIn, Indeed, Rekrute">
                    </div>
                </div>

                <div class="mb-4">
                    <label for="description" class="form-label text-white-50">Job Description <span class="text-danger">*</span></label>
                    <textarea class="form-control glass-input" id="description" name="description" rows="10" placeholder="Paste the job description text details here..."></textarea>
                    <div class="form-text text-muted">Or leave description empty if you want the app to try crawling the URL directly.</div>
                </div>

                <div class="text-end">
                    <button type="submit" class="btn btn-gradient-primary rounded-pill px-4" id="btn-submit">
                        <i class="bi bi-check-lg me-1"></i> Add Job Opportunity
                    </button>
                </div>
            </form>

            <div id="scrape-loader" class="text-center py-5 d-none">
                <div class="spinner-border text-light mb-3" style="width: 3rem; height: 3rem;" role="status">
                    <span class="visually-hidden">Crawling...</span>
                </div>
                <h4 class="text-white">Crawling Job Page URL...</h4>
                <p class="text-muted px-4">Our client is retrieving the job description from the web page. This will take a few seconds.</p>
            </div>
        </div>
    </div>

    <!-- Right Side Info Box -->
    <div class="col-lg-4">
        <div class="glass-card bg-primary bg-opacity-10 border-primary border-opacity-25">
            <h5 class="text-white mb-3"><i class="bi bi-info-circle-fill text-gradient-primary me-2"></i>Target Positions</h5>
            <p class="text-white-50 small mb-2">To get the best matching scores, target roles in our priority categories:</p>
            <ul class="text-white-50 small mb-4 ms-0 ps-3">
                <li>Technicien QHSE</li>
                <li>Animateur HSE</li>
                <li>Assistant Qualité</li>
            </ul>
            <p class="text-white-50 small mb-0">Our AI analyzer is calibrated to identify requirements matching these domains from the CV text profile.</p>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('job-form');
    const loader = document.getElementById('scrape-loader');
    const urlInput = document.getElementById('url');
    const descInput = document.getElementById('description');

    if (form) {
        form.addEventListener('submit', (e) => {
            if (urlInput.value && !descInput.value) {
                // Showing crawler loader
                form.classList.add('d-none');
                loader.classList.remove('d-none');
            }
        });
    }
});
</script>
