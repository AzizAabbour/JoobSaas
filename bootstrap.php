<?php
/**
 * JobSaaS Bootstrap
 * 
 * Initializes the application: loads environment, sets error handling,
 * configures sessions, and registers the autoloader.
 */

// Ensure minimum PHP version
if (version_compare(PHP_VERSION, '8.0.0', '<')) {
    die('JobSaaS requires PHP 8.0 or higher. Current version: ' . PHP_VERSION);
}

// Define base path
define('BASE_PATH', __DIR__);
define('APP_PATH', BASE_PATH . '/app');
define('VIEW_PATH', BASE_PATH . '/views');
define('STORAGE_PATH', BASE_PATH . '/storage');
define('PUBLIC_PATH', BASE_PATH . '/public');

// Load Composer autoloader
$autoloader = BASE_PATH . '/vendor/autoload.php';
if (!file_exists($autoloader)) {
    die('Composer dependencies not installed. Run: composer install');
}
require_once $autoloader;

// Load environment variables
$envFile = BASE_PATH . '/.env';
if (file_exists($envFile)) {
    $dotenv = Dotenv\Dotenv::createImmutable(BASE_PATH);
    $dotenv->load();
    $dotenv->required(['DB_HOST', 'DB_NAME', 'DB_USER'])->notEmpty();
} else {
    die('.env file not found. Copy .env.example to .env and configure it.');
}

// Define application constants from environment
define('APP_URL', rtrim($_ENV['APP_URL'] ?? 'http://localhost:8000', '/'));
define('APP_DEBUG', ($_ENV['APP_DEBUG'] ?? 'false') === 'true');

// Set error handling based on environment
$isDebug = ($_ENV['APP_DEBUG'] ?? 'false') === 'true';
if ($isDebug) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    ini_set('error_log', STORAGE_PATH . '/logs/error.log');
}

// Set default timezone
date_default_timezone_set('Africa/Casablanca');

// Configure session
$sessionName = $_ENV['SESSION_NAME'] ?? 'jobsaas_sess';
$sessionLifetime = (int)($_ENV['SESSION_LIFETIME'] ?? 7200);

ini_set('session.name', $sessionName);
ini_set('session.gc_maxlifetime', (string)$sessionLifetime);
ini_set('session.cookie_lifetime', (string)$sessionLifetime);
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

// Set secure cookie flag if HTTPS
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', '1');
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Regenerate session ID periodically to prevent fixation
if (!isset($_SESSION['_created'])) {
    $_SESSION['_created'] = time();
} elseif (time() - $_SESSION['_created'] > 1800) {
    session_regenerate_id(true);
    $_SESSION['_created'] = time();
}

// Initialize database connection
try {
    \App\Database::getInstance();
} catch (\Exception $e) {
    if ($isDebug) {
        die('Database connection failed: ' . $e->getMessage());
    } else {
        error_log('Database connection failed: ' . $e->getMessage());
        die('Database connection failed. Check your configuration.');
    }
}
