<?php

/**
 * XSS Protection helper - escapes output
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Generates dynamic URL matching APP_URL
 */
function url(string $path = ''): string
{
    return APP_URL . '/' . ltrim($path, '/');
}

/**
 * Render hidden CSRF token input field
 */
function csrf_field(): string
{
    $token = $_SESSION['csrf_token'] ?? '';
    return '<input type="hidden" name="csrf_token" value="' . e($token) . '">';
}

/**
 * Render flash message styling wrapper
 */
function display_flash_messages(): string
{
    $html = '';
    if (isset($_SESSION['flash'])) {
        foreach ($_SESSION['flash'] as $type => $message) {
            $class = $type === 'error' ? 'danger' : $type;
            $html .= '<div class="alert alert-' . e($class) . ' alert-dismissible fade show" role="alert">';
            $html .= e($message);
            $html .= '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
            $html .= '</div>';
        }
        unset($_SESSION['flash']);
    }
    return $html;
}

/**
 * Formats match score badges based on percentage
 */
function get_match_score_badge_class(int $score): string
{
    if ($score >= 80) return 'bg-success';
    if ($score >= 50) return 'bg-warning text-dark';
    return 'bg-danger';
}

/**
 * Log activity/events to database and log file
 */
function write_log(string $level, string $message, array $context = []): void
{
    $logDir = defined('STORAGE_PATH') ? STORAGE_PATH . '/logs' : __DIR__ . '/../../storage/logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0777, true);
    }
    $logFile = $logDir . '/app.log';
    $timestamp = date('Y-m-d H:i:s');
    $contextStr = !empty($context) ? ' ' . json_encode($context) : '';
    @file_put_contents($logFile, "[$timestamp] [$level] $message$contextStr\n", FILE_APPEND);

    try {
        $db = \App\Database::getInstance();
        $userId = $context['user_id'] ?? $_SESSION['user_id'] ?? null;
        $db->execute(
            "INSERT INTO logs (user_id, level, message) VALUES (?, ?, ?)",
            [$userId, $level, $message]
        );
    } catch (\Exception $e) {
        // Silently fail if database is not ready
    }
}
