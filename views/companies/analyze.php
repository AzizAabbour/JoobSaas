<div class="row justify-content-center">
    <div class="col-md-6">
        <div class="glass-card">
            <div class="mb-4 text-center">
                <i class="bi bi-search text-gradient-primary" style="font-size: 3rem;"></i>
                <h2 class="mt-2 text-white">Analyze Company Website</h2>
                <p class="text-muted">Crawls and parses details (About, Services, Values, Careers) automatically using AI</p>
            </div>

            <form action="<?= url('companies/analyze') ?>" method="POST" id="analyze-form">
                <?= csrf_field() ?>

                <div class="mb-3">
                    <label for="name" class="form-label text-white-50">Company Name</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary-subtle text-muted">
                            <i class="bi bi-building"></i>
                        </span>
                        <input type="text" class="form-control glass-input" id="name" name="name" placeholder="e.g. Google" required autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="website" class="form-label text-white-50">Website URL</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary-subtle text-muted">
                            <i class="bi bi-globe"></i>
                        </span>
                        <input type="url" class="form-control glass-input" id="website" name="website" placeholder="https://example.com" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-gradient-primary w-100 py-2.5 rounded-pill" id="btn-submit">
                    <i class="bi bi-cpu me-1"></i> Start AI Analysis
                </button>
            </form>

            <div id="analyze-loader" class="text-center py-4 d-none">
                <div class="spinner-border text-light mb-3" style="width: 3rem; height: 3rem;" role="status">
                    <span class="visually-hidden">Analyzing...</span>
                </div>
                <h4 class="text-white">Analyzing Company Website...</h4>
                <p class="text-muted px-4">Our crawler is retrieving website content and the AI model is synthesizing business profile data. This may take up to 20 seconds.</p>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('analyze-form');
    const loader = document.getElementById('analyze-loader');
    const btnSubmit = document.getElementById('btn-submit');

    if (form) {
        form.addEventListener('submit', () => {
            form.classList.add('d-none');
            loader.classList.remove('d-none');
        });
    }
});
</script>
