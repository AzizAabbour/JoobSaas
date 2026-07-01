<div class="row justify-content-center align-items-center" style="min-height: 75vh;">
    <div class="col-md-5 col-lg-4">
        <div class="glass-card" style="padding: 32px;">
            <div class="text-center mb-4">
                <div class="login-logo-icon mx-auto">
                    <i class="bi bi-briefcase-fill"></i>
                </div>
                <h2 class="mt-2" style="font-size: 1.25rem;">Welcome Back</h2>
                <p class="text-muted small">Sign in to manage your applications</p>
            </div>
            
            <form action="<?= url('login') ?>" method="POST">
                <?= csrf_field() ?>
                
                <div class="mb-3">
                    <label for="email" class="form-label">Email Address</label>
                    <input type="email" class="form-control" id="email" name="email" placeholder="name@company.com" required autofocus>
                </div>
                
                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" placeholder="••••••••" required>
                </div>
                
                <button type="submit" class="btn btn-gradient-primary w-100 py-2 mb-3">
                    Sign In
                </button>
                
                <div class="text-center mt-3">
                    <span class="text-muted small">Don't have an account? </span>
                    <a href="<?= url('register') ?>" class="small" style="font-weight: 500;">Register</a>
                </div>
            </form>
        </div>
    </div>
</div>
