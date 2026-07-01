<?php

namespace App\Controllers;

use App\Database;

class BaseController
{
    protected function db()
    {
        return Database::getInstance();
    }

    protected function render(string $viewPath, array $data = []): void
    {
        $filePath = BASE_PATH . '/views/' . $viewPath . '.php';

        if (!file_exists($filePath)) {
            die("View file not found: $filePath");
        }

        // Generate CSRF token if not exists
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        // Extract variables to be accessible in view
        extract($data);

        // Make helper variables available
        $csrf_token = $_SESSION['csrf_token'];
        $user = $this->currentUser();

        // Capture view content
        ob_start();
        include $filePath;
        $content = ob_get_clean();

        // Render main layout wrapper
        $layoutPath = BASE_PATH . '/views/partials/layout.php';
        if (file_exists($layoutPath)) {
            include $layoutPath;
        } else {
            echo $content;
        }
    }

    protected function json(array $data, int $statusCode = 200): void
    {
        header('Content-Type: application/json');
        http_response_code($statusCode);
        echo json_encode($data);
        exit;
    }

    protected function redirect(string $path): void
    {
        $url = APP_URL . '/' . ltrim($path, '/');
        header("Location: $url");
        exit;
    }

    protected function setFlash(string $key, string $message): void
    {
        $_SESSION['flash'][$key] = $message;
    }

    protected function getFlash(string $key): ?string
    {
        if (isset($_SESSION['flash'][$key])) {
            $msg = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return $msg;
        }
        return null;
    }

    protected function requireAuth(): void
    {
        if (!isset($_SESSION['user_id'])) {
            $this->setFlash('error', 'You must log in to access this page.');
            $this->redirect('login');
        }
    }

    protected function requireGuest(): void
    {
        if (isset($_SESSION['user_id'])) {
            $this->redirect('dashboard');
        }
    }

    protected function currentUser(): ?array
    {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }

        $stmt = $this->db()->prepare("SELECT id, name, email FROM users WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch();
        if ($user) {
            $user['username'] = $user['name']; // compatibility alias for views
        }
        return $user;
    }
}
