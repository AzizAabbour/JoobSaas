<?php
/**
 * JobSaaS Front Controller / Request Dispatcher
 */

// Load bootstrapping environment
require_once __DIR__ . '/../bootstrap.php';

// Load global helpers
require_once __DIR__ . '/../app/Helpers/functions.php';

// Load router definitions
$router = require_once __DIR__ . '/../routes/web.php';

// Resolve Request URI
$url = $_GET['url'] ?? parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// Clean URL from base directories if present (e.g. during subfolder hosting)
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
if ($scriptDir !== '/' && strpos($url, $scriptDir) === 0) {
    $url = substr($url, strlen($scriptDir));
}

$url = '/' . trim($url, '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

// Dispatch routing
$router->dispatch($url, $method);
