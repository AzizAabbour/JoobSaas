<?php

namespace App\Services;

use App\Database;
use Google\Client;
use Google\Service\Gmail;
use Google\Service\Gmail\Message;
use Exception;

class GmailService
{
    private Client $client;
    private int $userId;

    public function __construct(int $userId)
    {
        $this->userId = $userId;
        $this->client = new Client();
        
        $clientId = $this->getSetting('gmail_client_id', '');
        $clientSecret = $this->getSetting('gmail_client_secret', '');
        $redirectUri = $this->getSetting('gmail_redirect_uri', APP_URL . '/gmail/callback');

        if (!empty($clientId) && !empty($clientSecret)) {
            $this->client->setClientId($clientId);
            $this->client->setClientSecret($clientSecret);
            $this->client->setRedirectUri($redirectUri);
            $this->client->addScope(Gmail::GMAIL_SEND);
            $this->client->setAccessType('offline');
            $this->client->setApprovalPrompt('force'); // Ensures we receive a refresh token
        }
    }

    private function getSetting(string $key, ?string $default = null): ?string
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT setting_value FROM settings WHERE user_id = ? AND setting_key = ?");
        $stmt->execute([$this->userId, $key]);
        $row = $stmt->fetch();
        return $row ? $row['setting_value'] : $default;
    }

    private function saveSetting(string $key, string $value): void
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("
            INSERT INTO settings (user_id, setting_key, setting_value) 
            VALUES (?, ?, ?) 
            ON DUPLICATE KEY UPDATE setting_value = ?
        ");
        $stmt->execute([$this->userId, $key, $value, $value]);
    }

    /**
     * Generate Google authorization URL
     */
    public function getAuthUrl(): string
    {
        if (empty($this->client->getClientId())) {
            throw new Exception("Gmail Client ID and Secret must be configured in Settings first.");
        }
        return $this->client->createAuthUrl();
    }

    /**
     * Exchange code for tokens and save to database
     */
    public function authenticate(string $code): array
    {
        $accessToken = $this->client->fetchAccessTokenWithAuthCode($code);
        
        if (isset($accessToken['error'])) {
            throw new Exception("Google Authentication failed: " . ($accessToken['error_description'] ?? $accessToken['error']));
        }

        // Save entire token payload to database
        $this->saveSetting('gmail_token', json_encode($accessToken));
        
        write_log('INFO', "Gmail API successfully authorized for user {$this->userId}");
        return $accessToken;
    }

    /**
     * Check if user is authorized with Gmail API
     */
    public function isAuthorized(): bool
    {
        $tokenJson = $this->getSetting('gmail_token', '');
        if (empty($tokenJson)) {
            return false;
        }

        $token = json_decode($tokenJson, true);
        if (!$token) {
            return false;
        }

        $this->client->setAccessToken($token);
        
        // Refresh token if expired
        if ($this->client->isAccessTokenExpired()) {
            $refreshToken = $this->client->getRefreshToken() ?? $token['refresh_token'] ?? null;
            if ($refreshToken) {
                try {
                    $newToken = $this->client->fetchAccessTokenWithRefreshToken($refreshToken);
                    if (isset($newToken['error'])) {
                        write_log('ERROR', 'Failed to refresh Gmail access token: ' . json_encode($newToken));
                        return false;
                    }
                    
                    // Merge new token properties (like expires_in) with old refresh_token
                    $mergedToken = array_merge($token, $newToken);
                    $this->saveSetting('gmail_token', json_encode($mergedToken));
                    $this->client->setAccessToken($mergedToken);
                } catch (Exception $e) {
                    write_log('ERROR', 'Exception during Gmail token refresh: ' . $e->getMessage());
                    return false;
                }
            } else {
                return false;
            }
        }

        return true;
    }

    /**
     * Send email with attachment files
     */
    public function sendEmailWithAttachments(string $toEmail, string $subject, string $bodyText, array $attachments): string
    {
        if (!$this->isAuthorized()) {
            throw new Exception("Gmail account is not connected or token expired. Please connect Gmail in Settings.");
        }

        $gmail = new Gmail($this->client);

        // Build raw MIME email message
        $boundary = uniqid('np');
        $headers = [
            "MIME-Version: 1.0",
            "To: $toEmail",
            "Subject: =?utf-8?B?" . base64_encode($subject) . "?=",
            "Content-Type: multipart/mixed; boundary=$boundary",
            ""
        ];

        $mimeMessage = implode("\r\n", $headers);
        $mimeMessage .= "\r\n--$boundary\r\n";
        $mimeMessage .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $mimeMessage .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
        $mimeMessage .= $bodyText . "\r\n";

        // Attach files
        foreach ($attachments as $filename => $path) {
            if (!file_exists($path)) {
                write_log('WARNING', "Attachment not found: $path");
                continue;
            }

            $fileData = file_get_contents($path);
            $encodedData = chunk_split(base64_encode($fileData));
            
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $path);
            finfo_close($finfo);

            $mimeMessage .= "\r\n--$boundary\r\n";
            $mimeMessage .= "Content-Type: $mimeType; name=\"" . basename($filename) . "\"\r\n";
            $mimeMessage .= "Content-Description: " . basename($filename) . "\r\n";
            $mimeMessage .= "Content-Disposition: attachment; filename=\"" . basename($filename) . "\"; size=" . filesize($path) . ";\r\n";
            $mimeMessage .= "Content-Transfer-Encoding: base64\r\n\r\n";
            $mimeMessage .= $encodedData;
        }

        $mimeMessage .= "\r\n--$boundary--";

        // Base64URL encoding
        $rawMessage = base64_encode($mimeMessage);
        $rawMessage = str_replace(['+', '/', '='], ['-', '_', ''], $rawMessage);

        $message = new Message();
        $message->setRaw($rawMessage);

        try {
            $sentMessage = $gmail->users_messages->send('me', $message);
            $messageId = $sentMessage->getId();
            write_log('INFO', "Email successfully sent to $toEmail. Message ID: $messageId", ['user_id' => $this->userId]);
            return $messageId;
        } catch (Exception $e) {
            write_log('ERROR', 'Gmail send API failed: ' . $e->getMessage());
            throw new Exception("Gmail API Sending failed: " . $e->getMessage());
        }
    }
}
