<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Error - JobSaaS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="/public/css/app.css" rel="stylesheet">
</head>
<body class="login-page">
    <div class="login-card text-center">
        <div class="login-logo-icon bg-danger text-white">
            <i class="fas fa-bug"></i>
        </div>
        <h1 class="text-danger mt-3">500</h1>
        <p class="text-secondary">Internal Server Error</p>
        <p class="small text-muted"><?= isset($message) ? htmlspecialchars($message) : 'A system error has occurred. Please check system logs.' ?></p>
        <a href="/dashboard" class="btn btn-primary mt-3">Go to Dashboard</a>
    </div>
</body>
</html>
