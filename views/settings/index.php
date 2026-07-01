<div class="row mb-4">
    <div class="col-12">
        <h1 class="text-white">System Settings</h1>
        <p class="text-muted">Configure your AI providers, Gmail OAuth integrations, and dispatching throttles.</p>
    </div>
</div>

<form action="<?= url('settings') ?>" method="POST">
    <?= csrf_field() ?>
    
    <div class="row">
        <!-- Left Column: AI Config & Throttles -->
        <div class="col-lg-6">
            <!-- AI Providers Keys -->
            <div class="glass-card">
                <h4 class="text-white mb-3"><i class="bi bi-cpu text-gradient-primary me-2"></i>AI Providers</h4>
                <p class="text-muted small">Select your default AI provider and input your credentials. Only the default provider's key is required to operate.</p>
                
                <div class="mb-3">
                    <label for="ai_provider" class="form-label text-white-50">Default AI Provider</label>
                    <select class="form-select glass-input" id="ai_provider" name="ai_provider">
                        <option value="gemini" <?= ($settings['ai_provider'] ?? 'gemini') === 'gemini' ? 'selected' : '' ?>>Gemini (Flash 2.5)</option>
                        <option value="openai" <?= ($settings['ai_provider'] ?? '') === 'openai' ? 'selected' : '' ?>>OpenAI (GPT-4o Mini)</option>
                        <option value="claude" <?= ($settings['ai_provider'] ?? '') === 'claude' ? 'selected' : '' ?>>Anthropic Claude (Haiku)</option>
                        <option value="openrouter" <?= ($settings['ai_provider'] ?? '') === 'openrouter' ? 'selected' : '' ?>>OpenRouter (Llama 3)</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="gemini_api_key" class="form-label text-white-50">Gemini API Key</label>
                    <input type="password" class="form-control glass-input" id="gemini_api_key" name="gemini_api_key" value="<?= e($settings['gemini_api_key'] ?? '') ?>" placeholder="AIzaSy...">
                </div>

                <div class="mb-3">
                    <label for="openai_api_key" class="form-label text-white-50">OpenAI API Key</label>
                    <input type="password" class="form-control glass-input" id="openai_api_key" name="openai_api_key" value="<?= e($settings['openai_api_key'] ?? '') ?>" placeholder="sk-...">
                </div>

                <div class="mb-3">
                    <label for="claude_api_key" class="form-label text-white-50">Claude API Key</label>
                    <input type="password" class="form-control glass-input" id="claude_api_key" name="claude_api_key" value="<?= e($settings['claude_api_key'] ?? '') ?>" placeholder="sk-ant-...">
                </div>

                <div class="mb-3">
                    <label for="openrouter_api_key" class="form-label text-white-50">OpenRouter API Key</label>
                    <input type="password" class="form-control glass-input" id="openrouter_api_key" name="openrouter_api_key" value="<?= e($settings['openrouter_api_key'] ?? '') ?>" placeholder="sk-or-...">
                </div>
            </div>

            <!-- Delays & Limits -->
            <div class="glass-card">
                <h4 class="text-white mb-3"><i class="bi bi-clock-history text-gradient-secondary me-2"></i>Throttle Controls</h4>
                <p class="text-muted small">Configure limits to respect shared hosting request throttling and Google API quotas.</p>

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="daily_limit" class="form-label text-white-50">Daily Sending Limit</label>
                        <input type="number" class="form-control glass-input" id="daily_limit" name="daily_limit" value="<?= e($settings['daily_limit'] ?? '10') ?>" min="1" max="100" required>
                        <div class="form-text text-muted">Max applications sent per day.</div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label for="delay_seconds" class="form-label text-white-50">Send Delay (Seconds)</label>
                        <input type="number" class="form-control glass-input" id="delay_seconds" name="delay_seconds" value="<?= e($settings['delay_seconds'] ?? '5') ?>" min="1" max="60" required>
                        <div class="form-text text-muted">Wait interval during batch sends.</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Gmail Config -->
        <div class="col-lg-6">
            <div class="glass-card">
                <h4 class="text-white mb-3"><i class="bi bi-google text-gradient-primary me-2"></i>Gmail API Setup</h4>
                
                <?php if ($gmailConnected): ?>
                    <div class="alert alert-success d-flex align-items-center mb-4">
                        <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                        <div>
                            <strong>Gmail API Connected</strong><br>
                            <small class="text-white-50">Applications will be sent from your Google Mail address.</small>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-warning d-flex align-items-center mb-4">
                        <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
                        <div>
                            <strong>Gmail Disconnected</strong><br>
                            <small class="text-white-50">Google authorization is required to send emails.</small>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="mb-3">
                    <label for="gmail_client_id" class="form-label text-white-50">OAuth Client ID</label>
                    <input type="text" class="form-control glass-input" id="gmail_client_id" name="gmail_client_id" value="<?= e($settings['gmail_client_id'] ?? '') ?>" placeholder="12345678-abc.apps.googleusercontent.com">
                </div>

                <div class="mb-3">
                    <label for="gmail_client_secret" class="form-label text-white-50">OAuth Client Secret</label>
                    <input type="password" class="form-control glass-input" id="gmail_client_secret" name="gmail_client_secret" value="<?= e($settings['gmail_client_secret'] ?? '') ?>" placeholder="GOCSPX-...">
                </div>

                <div class="mb-4">
                    <label for="gmail_redirect_uri" class="form-label text-white-50">Authorized Redirect URI</label>
                    <input type="text" class="form-control glass-input" id="gmail_redirect_uri" name="gmail_redirect_uri" value="<?= e($settings['gmail_redirect_uri'] ?? '') ?>" placeholder="<?= url('gmail/callback') ?>">
                    <div class="form-text text-muted">This URI must exactly match the value entered in Google Cloud Console.</div>
                </div>

                <!-- Connect OAuth Trigger Button -->
                <?php if (!empty($settings['gmail_client_id']) && !empty($settings['gmail_client_secret'])): ?>
                    <a href="<?= url('gmail/connect') ?>" class="btn btn-outline-light w-100 rounded-pill border-secondary mb-3 hover-white">
                        <i class="bi bi-link-45deg me-1"></i> Connect / Reauthorize Gmail Account
                    </a>
                <?php else: ?>
                    <button class="btn btn-outline-light w-100 rounded-pill border-secondary mb-3 disabled">
                        <i class="bi bi-link-45deg me-1"></i> Save Config to Connect Gmail
                    </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Save Settings Buttons Footer -->
    <div class="row">
        <div class="col-12 text-end mt-2">
            <button type="submit" class="btn btn-gradient-primary rounded-pill px-4">
                <i class="bi bi-save me-1"></i> Save Configuration Settings
            </button>
        </div>
    </div>
</form>
