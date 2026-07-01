<?php

namespace App\Controllers;

use App\Models\User;

class AuthController extends BaseController
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    public function showLogin(): void
    {
        $this->requireGuest();
        $this->render('auth/login', ['title' => 'Login - JobSaaS']);
    }

    public function login(): void
    {
        $this->requireGuest();

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $this->setFlash('error', 'All fields are required.');
            $this->redirect('login');
        }

        $user = $this->userModel->findByEmail($email);

        if ($user && password_verify($password, $user['password_hash'])) {
            // Store details in session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            
            // Create user logs
            write_log('INFO', "User logged in successfully: {$user['email']}", ['user_id' => $user['id']]);

            $this->redirect('dashboard');
        } else {
            $this->setFlash('error', 'Invalid email or password.');
            $this->redirect('login');
        }
    }

    public function showRegister(): void
    {
        $this->requireGuest();
        $this->render('auth/register', ['title' => 'Register - JobSaaS']);
    }

    public function register(): void
    {
        $this->requireGuest();

        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if (empty($username) || empty($email) || empty($password) || empty($confirmPassword)) {
            $this->setFlash('error', 'All fields are required.');
            $this->redirect('register');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->setFlash('error', 'Please enter a valid email address.');
            $this->redirect('register');
        }

        if ($password !== $confirmPassword) {
            $this->setFlash('error', 'Passwords do not match.');
            $this->redirect('register');
        }

        if (strlen($password) < 8) {
            $this->setFlash('error', 'Password must be at least 8 characters long.');
            $this->redirect('register');
        }

        // Check if email already exists
        if ($this->userModel->findByEmail($email)) {
            $this->setFlash('error', 'An account with this email already exists.');
            $this->redirect('register');
        }

        try {
            $userId = $this->userModel->create($username, $email, $password);
            
            // Auto initialize user profiles entry
            $stmt = $this->db()->prepare("INSERT INTO profiles (user_id) VALUES (?)");
            $stmt->execute([$userId]);

            // Auto initialize default settings
            $defaultSettings = [
                'ai_provider' => 'gemini',
                'daily_limit' => '10',
                'delay_seconds' => '5',
                'gmail_client_id' => '',
                'gmail_client_secret' => '',
                'gmail_redirect_uri' => APP_URL . '/gmail/callback'
            ];
            $settingStmt = $this->db()->prepare("INSERT INTO settings (user_id, setting_key, setting_value) VALUES (?, ?, ?)");
            foreach ($defaultSettings as $key => $val) {
                $settingStmt->execute([$userId, $key, $val]);
            }

            write_log('INFO', "New user registered: $email", ['user_id' => $userId]);

            $this->setFlash('success', 'Registration successful. You can now log in.');
            $this->redirect('login');
        } catch (\PDOException $e) {
            write_log('ERROR', 'Registration failed: ' . $e->getMessage());
            $this->setFlash('error', 'An error occurred during registration. Please try again.');
            $this->redirect('register');
        }
    }

    public function logout(): void
    {
        if (isset($_SESSION['user_id'])) {
            write_log('INFO', "User logged out: {$_SESSION['username']}", ['user_id' => $_SESSION['user_id']]);
        }
        
        session_unset();
        session_destroy();
        
        session_start();
        $this->setFlash('success', 'You have been logged out.');
        $this->redirect('login');
    }
}
