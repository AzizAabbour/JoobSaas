<div class="row mb-4">
    <div class="col-12">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= url('applications') ?>" class="text-muted text-decoration-none">Queue</a></li>
                <li class="breadcrumb-item active text-white" aria-current="page">Review Application</li>
            </ol>
        </nav>
        <div class="d-flex justify-content-between align-items-center">
            <h1 class="text-white mb-0">Application Draft</h1>
            <span class="badge fs-5 bg-opacity-75 <?= $app['status'] === 'sent' ? 'bg-info' : ($app['status'] === 'approved' ? 'bg-success' : 'bg-secondary') ?> text-capitalize">
                <?= str_replace('_', ' ', $app['status']) ?>
            </span>
        </div>
    </div>
</div>

<div class="row">
    <!-- Left Column: Letter & Email Drafts -->
    <div class="col-lg-8">
        <!-- Contact Config Card -->
        <div class="glass-card mb-3">
            <h4 class="text-white mb-3"><i class="bi bi-person-lines-fill text-gradient-primary me-2"></i>Contact Recipient</h4>
            
            <form action="<?= url('applications/' . $app['id'] . '/status') ?>" method="POST" id="form-recipient">
                <?= csrf_field() ?>
                <input type="hidden" name="status" value="<?= e($app['status']) ?>">
                
                <div class="mb-3">
                    <label for="recipient_email" class="form-label text-white-50">Recipient Email Address <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary-subtle text-muted">
                            <i class="bi bi-envelope-at"></i>
                        </span>
                        <input type="email" class="form-control glass-input" id="recipient_email" name="recipient_email_direct" value="<?= e($app['company_contact'] ?? '') ?>" placeholder="recruiter@company.com" required>
                    </div>
                    <div class="form-text text-muted">Double check the email before dispatching.</div>
                </div>
            </form>
        </div>

        <!-- Email Draft Card -->
        <div class="glass-card mb-3">
            <h4 class="text-white mb-3"><i class="bi bi-chat-left-text text-gradient-secondary me-2"></i>Cover Email Content</h4>
            
            <div class="mb-3">
                <label class="text-white-50 small mb-1">Email Subject</label>
                <input type="text" class="form-control glass-input font-weight-500" value="<?= e($app['email_subject']) ?>" readonly>
            </div>
            
            <div>
                <label class="text-white-50 small mb-1">Email Body Draft</label>
                <textarea class="form-control glass-input text-white-50" rows="6" readonly><?= e($app['email_body']) ?></textarea>
            </div>
        </div>

        <!-- Motivation Letter Card -->
        <div class="glass-card">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="text-white mb-0"><i class="bi bi-file-earmark-text text-gradient-primary me-2"></i>Motivation Letter</h4>
                <?php if (!empty($app['letter_pdf_path'])): ?>
                    <a href="<?= url('applications/' . $app['id'] . '/download-letter') ?>" class="btn btn-outline-light btn-xs rounded-pill" style="font-size: 0.8rem; padding: 0.2rem 0.6rem;">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Download PDF
                    </a>
                <?php endif; ?>
            </div>
            <textarea class="form-control glass-input text-white-50" rows="18" readonly style="font-family: 'Courier New', Courier, monospace; font-size: 0.92rem; line-height: 1.4;"><?= e($app['letter_content']) ?></textarea>
        </div>
    </div>

    <!-- Right Column: Operations Panel -->
    <div class="col-lg-4">
        <!-- Review Action Panel -->
        <div class="glass-card bg-primary bg-opacity-10 border-primary border-opacity-25 mb-4">
            <h5 class="text-white mb-3"><i class="bi bi-send-check text-gradient-primary me-2"></i>Application Dispatch</h5>
            
            <?php if ($app['status'] === 'pending_review'): ?>
                <form action="<?= url('applications/' . $app['id'] . '/approve') ?>" method="POST" class="mb-3">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-gradient-primary w-100 rounded-pill py-2.5">
                        <i class="bi bi-check-circle me-1"></i> Approve Application
                    </button>
                </form>
                <p class="text-muted small text-center mb-0">Approve this application to queue it for sending.</p>
            <?php else: ?>
                <form action="<?= url('applications/' . $app['id'] . '/send') ?>" method="POST" id="form-send-app" onsubmit="return validateRecipientEmail();">
                    <?= csrf_field() ?>
                    <input type="hidden" name="recipient_email" id="submit_recipient_email">
                    <button type="submit" class="btn btn-gradient-secondary w-100 rounded-pill py-2.5">
                        <i class="bi bi-send-fill me-1"></i> Send Application via Gmail
                    </button>
                </form>
                <p class="text-muted small text-center mt-2 mb-0">Sends cover email + CV PDF + Motivation Letter PDF automatically.</p>
            <?php endif; ?>
        </div>

        <!-- Status & Tracking Panel -->
        <div class="glass-card">
            <h5 class="text-white mb-3">Status & Tracking</h5>
            
            <form action="<?= url('applications/' . $app['id'] . '/status') ?>" method="POST">
                <?= csrf_field() ?>
                
                <div class="mb-3">
                    <label for="status" class="form-label text-white-50">Application Status</label>
                    <select class="form-select glass-input" id="status" name="status">
                        <option value="pending_review" <?= $app['status'] === 'pending_review' ? 'selected' : '' ?>>Pending Review</option>
                        <option value="approved" <?= $app['status'] === 'approved' ? 'selected' : '' ?>>Approved / Queued</option>
                        <option value="sent" <?= $app['status'] === 'sent' ? 'selected' : '' ?>>Sent</option>
                        <option value="replied_positive" <?= $app['status'] === 'replied_positive' ? 'selected' : '' ?>>Interview Scheduled</option>
                        <option value="replied_negative" <?= $app['status'] === 'replied_negative' ? 'selected' : '' ?>>Rejection Received</option>
                        <option value="failed" <?= $app['status'] === 'failed' ? 'selected' : '' ?>>Failed</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="notes" class="form-label text-white-50">Tracking Notes</label>
                    <textarea class="form-control glass-input" id="notes" name="notes" rows="4" placeholder="Enter comments, interview dates, or follow-up timelines here..."><?= e($app['notes']) ?></textarea>
                </div>

                <button type="submit" class="btn btn-outline-light w-100 rounded-pill border-secondary">
                    <i class="bi bi-arrow-repeat me-1"></i> Update Tracker Details
                </button>
            </form>
        </div>
    </div>
</div>

<script>
function validateRecipientEmail() {
    const emailVal = document.getElementById('recipient_email').value;
    if (!emailVal) {
        alert('Please provide a recipient email address in the contact card before sending.');
        return false;
    }
    
    // Copy the email value to the sending form hidden input
    document.getElementById('submit_recipient_email').value = emailVal;
    return true;
}

// Auto sync email updates to database if modified (or handle locally)
document.getElementById('recipient_email').addEventListener('blur', () => {
    const emailVal = document.getElementById('recipient_email').value;
    if (emailVal) {
        // We can make a silent save of recipient email if needed
    }
});
</script>
