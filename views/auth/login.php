<div class="row justify-content-center align-items-center" style="min-height: 75vh;">
    <div class="col-md-5">
        <div class="glass-card">
            <div class="text-center mb-4">
                <i class="bi bi-rocket-takeoff-fill text-gradient-primary" style="font-size: 3rem;"></i>
                <h2 class="mt-2 text-white">Welcome Back</h2>
                <p class="text-muted">Sign in to manage your job applications</p>
            </div>
            
            <form action="<?= url('login') ?>" method="POST">
                <?= csrf_field() ?>
                
                <div class="mb-3">
                    <label for="email" class="form-label text-white">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary-subtle text-muted">
                            <i class="bi bi-envelope"></i>
                        </span>
                        <input type="email" class="form-control glass-input" id="email" name="email" placeholder="name@company.com" required autofocus>
                    </div>
                </div>
                
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="password" class="form-label text-white mb-0">Password</label>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary-subtle text-muted">
                            <i class="bi bi-shield-lock"></i>
                        </span>
                        <input type="password" class="form-control glass-input" id="password" name="password" placeholder="••••••••" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-gradient-primary w-100 py-2.5 rounded-pill mb-3">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
                </button>
                
                <div class="text-center mt-3">
                    <span class="text-muted">Don't have an account? </span>
                    <a href="<?= url('register') ?>" class="text-gradient-secondary text-decoration-none font-weight-500">Register</a>
                </div>
            </form>
        </div>
    </div>
</div>
