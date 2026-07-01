<div class="row justify-content-center align-items-center" style="min-height: 75vh;">
    <div class="col-md-5">
        <div class="glass-card">
            <div class="text-center mb-4">
                <i class="bi bi-person-plus-fill text-gradient-secondary" style="font-size: 3rem;"></i>
                <h2 class="mt-2 text-white">Create Account</h2>
                <p class="text-muted">Start tracking & auto-applying to jobs</p>
            </div>
            
            <form action="<?= url('register') ?>" method="POST">
                <?= csrf_field() ?>
                
                <div class="mb-3">
                    <label for="username" class="form-label text-white">Full Name / Username</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary-subtle text-muted">
                            <i class="bi bi-person"></i>
                        </span>
                        <input type="text" class="form-control glass-input" id="username" name="username" placeholder="John Doe" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label text-white">Email Address</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary-subtle text-muted">
                            <i class="bi bi-envelope"></i>
                        </span>
                        <input type="email" class="form-control glass-input" id="email" name="email" placeholder="name@domain.com" required>
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label text-white">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary-subtle text-muted">
                            <i class="bi bi-shield-lock"></i>
                        </span>
                        <input type="password" class="form-control glass-input" id="password" name="password" placeholder="Min. 8 characters" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="confirm_password" class="form-label text-white">Confirm Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-transparent border-secondary-subtle text-muted">
                            <i class="bi bi-shield-lock"></i>
                        </span>
                        <input type="password" class="form-control glass-input" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required>
                    </div>
                </div>
                
                <button type="submit" class="btn btn-gradient-secondary w-100 py-2.5 rounded-pill mb-3">
                    <i class="bi bi-person-plus me-1"></i> Register Now
                </button>
                
                <div class="text-center mt-3">
                    <span class="text-muted">Already have an account? </span>
                    <a href="<?= url('login') ?>" class="text-gradient-primary text-decoration-none font-weight-500">Sign In</a>
                </div>
            </form>
        </div>
    </div>
</div>
