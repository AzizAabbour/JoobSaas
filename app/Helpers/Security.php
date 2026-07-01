<?php
namespace App\Helpers;

/**
 * Security Helper
 * 
 * Provides CSRF protection, XSS sanitization, input validation,
 * and password hashing utilities.
 */
class Security
{
    /**
     * Generate a CSRF token and store it in the session
     */
    public static function generateCsrfToken(): string
    {
        $token = bin2hex(random_bytes(32));
        $_SESSION['_csrf_token'] = $token;
        $_SESSION['_csrf_time'] = time();
        return $token;
    }

    /**
     * Get the current CSRF token (generates one if none exists)
     */
    public static function getCsrfToken(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            return self::generateCsrfToken();
        }
        return $_SESSION['_csrf_token'];
    }

    /**
     * Generate an HTML hidden input for CSRF
     */
    public static function csrfField(): string
    {
        $token = self::getCsrfToken();
        return '<input type="hidden" name="_csrf_token" value="' . htmlspecialchars($token) . '">';
    }

    /**
     * Validate a submitted CSRF token
     * Tokens expire after 2 hours
     */
    public static function validateCsrfToken(?string $token): bool
    {
        if (empty($token) || empty($_SESSION['_csrf_token'])) {
            return false;
        }

        // Check token match
        if (!hash_equals($_SESSION['_csrf_token'], $token)) {
            return false;
        }

        // Check expiry (2 hours)
        $tokenTime = $_SESSION['_csrf_time'] ?? 0;
        if (time() - $tokenTime > 7200) {
            self::generateCsrfToken();
            return false;
        }

        return true;
    }

    /**
     * Verify CSRF from POST request — halts execution on failure
     */
    public static function verifyCsrf(): void
    {
        $token = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        
        if (!self::validateCsrfToken($token)) {
            http_response_code(403);
            die('Invalid or expired security token. Please refresh and try again.');
        }
    }

    /**
     * Escape output for HTML (XSS prevention)
     */
    public static function escape(?string $value): string
    {
        if ($value === null) return '';
        return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    /**
     * Sanitize input string — remove tags and trim
     */
    public static function sanitize(?string $value): string
    {
        if ($value === null) return '';
        return trim(strip_tags($value));
    }

    /**
     * Sanitize email
     */
    public static function sanitizeEmail(?string $email): string
    {
        if ($email === null) return '';
        return filter_var(trim($email), FILTER_SANITIZE_EMAIL) ?: '';
    }

    /**
     * Validate email format
     */
    public static function isValidEmail(?string $email): bool
    {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Sanitize URL
     */
    public static function sanitizeUrl(?string $url): string
    {
        if ($url === null) return '';
        return filter_var(trim($url), FILTER_SANITIZE_URL) ?: '';
    }

    /**
     * Validate URL format
     */
    public static function isValidUrl(?string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    /**
     * Sanitize integer
     */
    public static function sanitizeInt(mixed $value): int
    {
        return (int)filter_var($value, FILTER_SANITIZE_NUMBER_INT);
    }

    /**
     * Hash a password using bcrypt with cost factor 12
     */
    public static function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    /**
     * Verify a password against its hash
     */
    public static function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Generate a random token for API keys, etc.
     */
    public static function generateToken(int $length = 32): string
    {
        return bin2hex(random_bytes($length));
    }

    /**
     * Simple encryption for storing API keys in database
     * Uses AES-256-CBC with APP_KEY as the key
     */
    public static function encrypt(string $data): string
    {
        $key = substr(hash('sha256', $_ENV['APP_KEY'] ?? 'default-key'), 0, 32);
        $iv = random_bytes(16);
        $encrypted = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv);
        return base64_encode($iv . '::' . $encrypted);
    }

    /**
     * Decrypt data encrypted with the encrypt() method
     */
    public static function decrypt(string $data): string
    {
        $key = substr(hash('sha256', $_ENV['APP_KEY'] ?? 'default-key'), 0, 32);
        $decoded = base64_decode($data);
        
        if ($decoded === false) return '';
        
        $parts = explode('::', $decoded, 2);
        if (count($parts) !== 2) return '';
        
        [$iv, $encrypted] = $parts;
        $decrypted = openssl_decrypt($encrypted, 'aes-256-cbc', $key, 0, $iv);
        
        return $decrypted ?: '';
    }

    /**
     * Sanitize a filename to prevent directory traversal
     */
    public static function sanitizeFilename(string $filename): string
    {
        // Remove directory components
        $filename = basename($filename);
        // Remove special characters except dot, dash, underscore
        $filename = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename);
        return $filename;
    }

    /**
     * Rate limiting using session (simple implementation for shared hosting)
     * Returns true if within limits, false if rate limited
     */
    public static function rateLimit(string $action, int $maxAttempts = 5, int $windowSeconds = 300): bool
    {
        $key = '_rate_' . $action;
        
        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = ['attempts' => 0, 'window_start' => time()];
        }

        $data = &$_SESSION[$key];

        // Reset window if expired
        if (time() - $data['window_start'] > $windowSeconds) {
            $data = ['attempts' => 0, 'window_start' => time()];
        }

        $data['attempts']++;

        return $data['attempts'] <= $maxAttempts;
    }
}
