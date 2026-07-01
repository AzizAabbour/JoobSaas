<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'JobSaaS — AI Job Application Hub') ?></title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.2/font/bootstrap-icons.min.css">
    
    <!-- Custom Style Sheet -->
    <link rel="stylesheet" href="<?= url('css/app.css') ?>">
    
    <!-- Chart.js (Loaded only when user is logged in for analytics/dashboard) -->
    <?php if ($user): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <?php endif; ?>
</head>
<body>
    <!-- Navigation Header -->
    <nav class="navbar navbar-expand-lg glass-nav mb-0 sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="<?= url() ?>">
                <i class="bi bi-briefcase-fill text-gradient-primary me-2" style="font-size:1.2rem;"></i>
                <span class="brand-text">Job<span>SaaS</span></span>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarContent" aria-controls="navbarContent" aria-expanded="false" aria-label="Toggle navigation">
                <i class="bi bi-list"></i>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarContent">
                <?php if ($user): ?>
                    <!-- Logged In Links -->
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], 'dashboard') !== false || $_SERVER['REQUEST_URI'] == '/' ? 'active' : '' ?>" href="<?= url('dashboard') ?>">
                                <i class="bi bi-grid me-1"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], 'profile') !== false ? 'active' : '' ?>" href="<?= url('profile') ?>">
                                <i class="bi bi-person me-1"></i> Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], 'companies') !== false ? 'active' : '' ?>" href="<?= url('companies') ?>">
                                <i class="bi bi-building me-1"></i> Companies
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], 'jobs') !== false ? 'active' : '' ?>" href="<?= url('jobs') ?>">
                                <i class="bi bi-briefcase me-1"></i> Jobs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], 'applications') !== false ? 'active' : '' ?>" href="<?= url('applications') ?>">
                                <i class="bi bi-send me-1"></i> Queue
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], 'analytics') !== false ? 'active' : '' ?>" href="<?= url('analytics') ?>">
                                <i class="bi bi-bar-chart me-1"></i> Analytics
                            </a>
                        </li>
                    </ul>
                    
                    <!-- Right Actions -->
                    <div class="d-flex align-items-center">
                        <a href="<?= url('settings') ?>" class="btn btn-outline-secondary btn-sm me-3">
                            <i class="bi bi-gear me-1"></i> Settings
                        </a>
                        <div class="dropdown">
                            <a class="dropdown-toggle user-profile-dropdown d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <div class="avatar-circle me-2"><?= strtoupper(substr($user['name'] ?? '', 0, 1)) ?></div>
                                <span class="d-none d-md-inline"><?= e($user['name'] ?? '') ?></span>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end glass-dropdown mt-2">
                                <li><a class="dropdown-item" href="<?= url('profile') ?>"><i class="bi bi-person me-2"></i> My Profile</a></li>
                                <li><a class="dropdown-item" href="<?= url('settings') ?>"><i class="bi bi-shield-lock me-2"></i> Settings</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item text-danger" href="<?= url('logout') ?>"><i class="bi bi-box-arrow-right me-2"></i> Logout</a></li>
                            </ul>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Guest Links -->
                    <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link" href="<?= url('login') ?>"><i class="bi bi-box-arrow-in-right me-1"></i> Login</a>
                        </li>
                        <li class="nav-item ms-lg-2">
                            <a class="btn btn-gradient-primary btn-sm px-3 py-2" href="<?= url('register') ?>"><i class="bi bi-person-plus me-1"></i> Register</a>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="container main-container py-4">
        <!-- Flash Messages -->
        <?= display_flash_messages() ?>
        
        <!-- Page Content -->
        <?= $content ?>
    </div>

    <!-- Footer -->
    <footer class="mt-5 text-center">
        <div class="container">
            <small>&copy; <?= date('Y') ?> JobSaaS — Built with Security, AI, and Speed.</small>
        </div>
    </footer>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Core App JS -->
    <script src="<?= url('js/app.js') ?>"></script>
</body>
</html>
