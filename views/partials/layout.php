<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'JobSaaS — AI Job Application Hub') ?></title>
    
    <!-- Google Fonts: Outfit & Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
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
    <!-- Background Glow Blobs for Glassmorphism Context -->
    <div class="glow-bg">
        <div class="blob blob-1"></div>
        <div class="blob blob-2"></div>
        <div class="blob blob-3"></div>
    </div>

    <!-- Navigation Header -->
    <nav class="navbar navbar-expand-lg glass-nav mb-4 sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="<?= url() ?>">
                <i class="bi bi-rocket-takeoff-fill text-gradient-primary me-2 fs-4"></i>
                <span class="brand-text">Job<span class="text-gradient-secondary">SaaS</span></span>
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
                                <i class="bi bi-grid-1x2-fill me-1"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], 'profile') !== false ? 'active' : '' ?>" href="<?= url('profile') ?>">
                                <i class="bi bi-file-earmark-person-fill me-1"></i> Profile/CV
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], 'companies') !== false ? 'active' : '' ?>" href="<?= url('companies') ?>">
                                <i class="bi bi-building-fill me-1"></i> Companies
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], 'jobs') !== false ? 'active' : '' ?>" href="<?= url('jobs') ?>">
                                <i class="bi bi-briefcase-fill me-1"></i> Jobs
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], 'applications') !== false ? 'active' : '' ?>" href="<?= url('applications') ?>">
                                <i class="bi bi-envelope-paper-fill me-1"></i> Queue
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?= strpos($_SERVER['REQUEST_URI'], 'analytics') !== false ? 'active' : '' ?>" href="<?= url('analytics') ?>">
                                <i class="bi bi-pie-chart-fill me-1"></i> Analytics
                            </a>
                        </li>
                    </ul>
                    
                    <!-- Right Actions -->
                    <div class="d-flex align-items-center">
                        <a href="<?= url('settings') ?>" class="btn btn-outline-secondary btn-sm me-3">
                            <i class="bi bi-gear-fill me-1"></i> Settings
                        </a>
                        <div class="dropdown">
                            <a class="dropdown-toggle user-profile-dropdown d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <div class="avatar-circle me-2"><?= strtoupper(substr($user['username'], 0, 1)) ?></div>
                                <span class="d-none d-md-inline"><?= e($user['username']) ?></span>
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
                            <a class="btn btn-gradient-primary btn-sm rounded-pill px-3 py-2" href="<?= url('register') ?>"><i class="bi bi-person-plus me-1"></i> Register</a>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Main Content Grid -->
    <div class="container main-container py-3">
        <!-- Flash Messages Display -->
        <?= display_flash_messages() ?>
        
        <!-- Extracted Sub-View Content -->
        <?= $content ?>
    </div>

    <!-- Footer -->
    <footer class="py-4 mt-5 border-top border-secondary-subtle bg-black bg-opacity-20 text-center">
        <div class="container text-muted">
            <small>&copy; <?= date('Y') ?> JobSaaS — Built with Security, AI, and Speed. All rights reserved.</small>
        </div>
    </footer>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Core App JS -->
    <script src="<?= url('js/app.js') ?>"></script>
</body>
</html>
