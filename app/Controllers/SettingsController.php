<?php

namespace App\Controllers;

use App\Services\GmailService;

class SettingsController extends BaseController
{
    public function __construct()
    {
        $this->requireAuth();
    }

    public function index(): void
    {
        $userId = $_SESSION['user_id'];

        // Retrieve settings
        $stmt = $this->db()->prepare("SELECT setting_key, setting_value FROM settings WHERE user_id = ?");
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll();

        $settings = [];
        foreach ($rows as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        // Check if Gmail is connected
        $gmail = new GmailService($userId);
        $gmailConnected = false;
        try {
            $gmailConnected = $gmail->isAuthorized();
        } catch (\Exception $e) {
            // Log warning but don't crash
            write_log('WARNING', 'Settings page connection check failed: ' . $e->getMessage());
        }

        $this->render('settings/index', [
            'title' => 'Settings - JobSaaS',
            'settings' => $settings,
            'gmailConnected' => $gmailConnected
        ]);
    }

    public function update(): void
    {
        $userId = $_SESSION['user_id'];

        $aiProvider = $_POST['ai_provider'] ?? 'gemini';
        $openaiKey = trim($_POST['openai_api_key'] ?? '');
        $claudeKey = trim($_POST['claude_api_key'] ?? '');
        $geminiKey = trim($_POST['gemini_api_key'] ?? '');
        $openrouterKey = trim($_POST['openrouter_api_key'] ?? '');
        
        $gmailClientId = trim($_POST['gmail_client_id'] ?? '');
        $gmailClientSecret = trim($_POST['gmail_client_secret'] ?? '');
        $gmailRedirectUri = trim($_POST['gmail_redirect_uri'] ?? '');

        $dailyLimit = (int)($_POST['daily_limit'] ?? 10);
        $delaySeconds = (int)($_POST['delay_seconds'] ?? 5);

        $params = [
            'ai_provider' => $aiProvider,
            'openai_api_key' => $openaiKey,
            'claude_api_key' => $claudeKey,
            'gemini_api_key' => $geminiKey,
            'openrouter_api_key' => $openrouterKey,
            'gmail_client_id' => $gmailClientId,
            'gmail_client_secret' => $gmailClientSecret,
            'gmail_redirect_uri' => $gmailRedirectUri,
            'daily_limit' => (string)$dailyLimit,
            'delay_seconds' => (string)$delaySeconds
        ];

        try {
            $stmt = $this->db()->prepare("
                INSERT INTO settings (user_id, setting_key, setting_value) 
                VALUES (?, ?, ?) 
                ON DUPLICATE KEY UPDATE setting_value = ?
            ");

            foreach ($params as $key => $value) {
                $stmt->execute([$userId, $key, $value, $value]);
            }

            write_log('INFO', 'Settings updated successfully.', ['user_id' => $userId]);
            $this->setFlash('success', 'Settings updated successfully.');
        } catch (\PDOException $e) {
            write_log('ERROR', 'Settings update failed: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to save settings.');
        }

        $this->redirect('settings');
    }

    public function connectGmail(): void
    {
        $userId = $_SESSION['user_id'];
        
        try {
            $gmail = new GmailService($userId);
            $authUrl = $gmail->getAuthUrl();
            
            // Redirect user to Google OAuth consent
            header("Location: " . $authUrl);
            exit;
        } catch (\Exception $e) {
            write_log('ERROR', 'Gmail OAuth redirect failed: ' . $e->getMessage());
            $this->setFlash('error', 'Gmail Connection failed: ' . $e->getMessage());
            $this->redirect('settings');
        }
    }

    public function gmailCallback(): void
    {
        $userId = $_SESSION['user_id'];
        $code = $_GET['code'] ?? null;
        $error = $_GET['error'] ?? null;

        if ($error) {
            write_log('ERROR', "Gmail OAuth callback returned error: $error");
            $this->setFlash('error', "Gmail Authorization failed: $error");
            $this->redirect('settings');
        }

        if (empty($code)) {
            $this->setFlash('error', 'Invalid OAuth callback response.');
            $this->redirect('settings');
        }

        try {
            $gmail = new GmailService($userId);
            $gmail->authenticate($code);
            
            $this->setFlash('success', 'Gmail account connected successfully!');
        } catch (\Exception $e) {
            write_log('ERROR', 'Gmail OAuth callback exchange failed: ' . $e->getMessage());
            $this->setFlash('error', 'Gmail connection failed: ' . $e->getMessage());
        }

        $this->redirect('settings');
    }
}
