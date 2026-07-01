<?php

namespace App\Controllers;

use App\Services\GmailService;

class ApplicationController extends BaseController
{
    public function __construct()
    {
        $this->requireAuth();
    }

    public function index(): void
    {
        $userId = $_SESSION['user_id'];

        // Retrieve queue
        $stmt = $this->db()->prepare("
            SELECT a.*, j.title AS job_title, c.name AS company_name 
            FROM applications a
            JOIN jobs j ON a.job_id = j.id
            LEFT JOIN companies c ON j.company_id = c.id
            WHERE a.user_id = ?
            ORDER BY a.updated_at DESC
        ");
        $stmt->execute([$userId]);
        $applications = $stmt->fetchAll();

        $this->render('applications/index', [
            'title' => 'Applications Queue - JobSaaS',
            'applications' => $applications
        ]);
    }

    public function show(int $id): void
    {
        $userId = $_SESSION['user_id'];

        // Retrieve application, job, company, letter and email
        $stmt = $this->db()->prepare("
            SELECT a.*, 
                   j.title AS job_title, j.description AS job_description, j.url AS job_url,
                   c.name AS company_name, c.website AS company_website,
                   l.content AS letter_content, l.pdf_path AS letter_pdf_path,
                   e.subject AS email_subject, e.body AS email_body, e.status AS email_status
            FROM applications a
            JOIN jobs j ON a.job_id = j.id
            LEFT JOIN companies c ON j.company_id = c.id
            LEFT JOIN letters l ON a.letter_id = l.id
            LEFT JOIN emails e ON e.application_id = a.id
            WHERE a.id = ? AND a.user_id = ?
        ");
        $stmt->execute([$id, $userId]);
        $app = $stmt->fetch();

        if (!$app) {
            $this->setFlash('error', 'Application not found.');
            $this->redirect('applications');
        }

        $this->render('applications/show', [
            'title' => 'Review Application - JobSaaS',
            'app' => $app
        ]);
    }

    public function approve(int $id): void
    {
        $userId = $_SESSION['user_id'];

        try {
            $stmt = $this->db()->prepare("
                UPDATE applications 
                SET status = 'approved' 
                WHERE id = ? AND user_id = ? AND status = 'pending_review'
            ");
            $stmt->execute([$id, $userId]);

            if ($stmt->rowCount() > 0) {
                write_log('INFO', "Application approved.", ['app_id' => $id]);
                $this->setFlash('success', 'Application approved and queued for sending.');
            } else {
                $this->setFlash('error', 'Could not approve application. Make sure it is in pending review status.');
            }
        } catch (\PDOException $e) {
            write_log('ERROR', 'Approve failed: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to approve application.');
        }

        $this->redirect("applications/$id");
    }

    public function updateStatus(int $id): void
    {
        $userId = $_SESSION['user_id'];
        $status = $_POST['status'] ?? null;
        $notes = trim($_POST['notes'] ?? '');

        $validStatuses = ['pending_review', 'approved', 'replied_positive', 'replied_negative', 'failed'];
        if (!in_all($status, $validStatuses)) {
            $status = 'pending_review';
        }

        try {
            $stmt = $this->db()->prepare("
                UPDATE applications 
                SET status = ?, notes = ? 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$status, $notes, $id, $userId]);

            write_log('INFO', "Application status updated manually to $status.", ['app_id' => $id]);
            $this->setFlash('success', 'Application status updated.');
        } catch (\PDOException $e) {
            write_log('ERROR', 'Status update failed: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to update status.');
        }

        $this->redirect("applications/$id");
    }

    public function send(int $id): void
    {
        $userId = $_SESSION['user_id'];
        
        try {
            $this->processApplicationSend($id, $userId);
            $this->setFlash('success', 'Email sent successfully via Gmail API!');
        } catch (\Exception $e) {
            $this->setFlash('error', 'Failed to send: ' . $e->getMessage());
        }

        $this->redirect("applications/$id");
    }

    public function sendAll(): void
    {
        $userId = $_SESSION['user_id'];

        // Get all approved applications
        $stmt = $this->db()->prepare("
            SELECT id FROM applications 
            WHERE user_id = ? AND status = 'approved'
        ");
        $stmt->execute([$userId]);
        $apps = $stmt->fetchAll();

        if (empty($apps)) {
            $this->setFlash('info', 'No approved applications in queue.');
            $this->redirect('applications');
        }

        // Get sending limits and delays
        $delayStmt = $this->db()->prepare("SELECT setting_value FROM settings WHERE user_id = ? AND setting_key = 'delay_seconds'");
        $delayStmt->execute([$userId]);
        $delay = (int)($delayStmt->fetch()['setting_value'] ?? 5);

        $successCount = 0;
        $failCount = 0;

        foreach ($apps as $index => $app) {
            // Apply delay between sends (except first)
            if ($index > 0 && $delay > 0) {
                sleep($delay);
            }

            try {
                $this->processApplicationSend($app['id'], $userId);
                $successCount++;
            } catch (\Exception $e) {
                write_log('ERROR', "Batch sending failed for App ID {$app['id']}: " . $e->getMessage());
                $failCount++;
            }
        }

        $this->setFlash('success', "Batch send completed. Successfully sent: $successCount, Failed: $failCount.");
        $this->redirect('applications');
    }

    /**
     * Internal sending dispatcher logic
     */
    private function processApplicationSend(int $appId, int $userId): void
    {
        // 1. Fetch email draft, letter files and job details
        $stmt = $this->db()->prepare("
            SELECT a.*, 
                   j.title AS job_title, c.contact_info AS company_contact,
                   l.pdf_path AS letter_pdf,
                   e.subject AS email_subject, e.body AS email_body,
                   p.cv_path AS cv_pdf
            FROM applications a
            JOIN jobs j ON a.job_id = j.id
            LEFT JOIN companies c ON j.company_id = c.id
            LEFT JOIN letters l ON a.letter_id = l.id
            LEFT JOIN emails e ON e.application_id = a.id
            LEFT JOIN profiles p ON a.user_id = p.user_id
            WHERE a.id = ? AND a.user_id = ?
        ");
        $stmt->execute([$appId, $userId]);
        $data = $stmt->fetch();

        if (!$data) {
            throw new \Exception("Application details not found.");
        }

        $toEmail = $data['company_contact'] ?? '';
        $subject = $data['email_subject'] ?? '';
        $body = $data['email_body'] ?? '';
        
        if (empty($toEmail)) {
            // Check if user set it or throw error
            if (isset($_POST['recipient_email']) && filter_var($_POST['recipient_email'], FILTER_VALIDATE_EMAIL)) {
                $toEmail = trim($_POST['recipient_email']);
                // Save it to company info if company present
                $jobStmt = $this->db()->prepare("SELECT company_id FROM jobs WHERE id = ?");
                $jobStmt->execute([$data['job_id']]);
                $companyId = $jobStmt->fetch()['company_id'] ?? null;
                if ($companyId) {
                    $upComp = $this->db()->prepare("UPDATE companies SET contact_info = ? WHERE id = ?");
                    $upComp->execute([$toEmail, $companyId]);
                }
            } else {
                throw new \Exception("Recipient email is missing. Please configure company contact email first.");
            }
        }

        if (empty($subject) || empty($body)) {
            throw new \Exception("Email subject or body draft is missing. Please regenerate application.");
        }

        if (empty($data['cv_pdf'])) {
            throw new \Exception("Candidate CV PDF is missing. Please upload your CV on Profile page first.");
        }

        $cvFilePath = BASE_PATH . '/storage/cv/' . $data['cv_pdf'];
        if (!file_exists($cvFilePath)) {
            throw new \Exception("CV PDF file not found on server disk. Please re-upload CV.");
        }

        $attachments = [];
        $attachments['CV_' . str_replace(' ', '_', $data['job_title']) . '.pdf'] = $cvFilePath;

        // Attach letter if present
        if (!empty($data['letter_pdf'])) {
            $letterFilePath = BASE_PATH . '/storage/letters/' . $data['letter_pdf'];
            if (file_exists($letterFilePath)) {
                $attachments['Letter_' . str_replace(' ', '_', $data['job_title']) . '.pdf'] = $letterFilePath;
            }
        }

        // 2. Dispatch via GmailService
        $gmail = new GmailService($userId);
        
        // Update application to sending state
        $upState = $this->db()->prepare("UPDATE applications SET status = 'sending' WHERE id = ?");
        $upState->execute([$appId]);

        try {
            $messageId = $gmail->sendEmailWithAttachments($toEmail, $subject, $body, $attachments);

            // Update email records
            $upEmail = $this->db()->prepare("
                UPDATE emails 
                SET status = 'sent', sent_at = NOW(), message_id = ?, error_message = NULL 
                WHERE application_id = ?
            ");
            $upEmail->execute([$messageId, $appId]);

            // Update application status
            $upApp = $this->db()->prepare("UPDATE applications SET status = 'sent' WHERE id = ?");
            $upApp->execute([$appId]);

            write_log('INFO', "Application sent successfully to $toEmail", ['app_id' => $appId, 'message_id' => $messageId]);

        } catch (\Exception $e) {
            // Update states on failure
            $upEmail = $this->db()->prepare("
                UPDATE emails 
                SET status = 'failed', error_message = ? 
                WHERE application_id = ?
            ");
            $upEmail->execute([$e->getMessage(), $appId]);

            $upApp = $this->db()->prepare("UPDATE applications SET status = 'failed' WHERE id = ?");
            $upApp->execute([$appId]);

            throw $e;
        }
    }

    public function downloadLetter(int $id): void
    {
        $userId = $_SESSION['user_id'];

        $stmt = $this->db()->prepare("
            SELECT l.pdf_path 
            FROM applications a
            JOIN letters l ON a.letter_id = l.id
            WHERE a.id = ? AND a.user_id = ?
        ");
        $stmt->execute([$id, $userId]);
        $letter = $stmt->fetch();

        if (!$letter || empty($letter['pdf_path'])) {
            $this->setFlash('error', 'Motivation letter PDF not found.');
            $this->redirect("applications/$id");
        }

        $filePath = BASE_PATH . '/storage/letters/' . $letter['pdf_path'];

        if (!file_exists($filePath)) {
            $this->setFlash('error', 'PDF file is missing on the server disk.');
            $this->redirect("applications/$id");
        }

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Pragma: public');
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        readfile($filePath);
        exit;
    }
}

/**
 * Basic in_all polyfill/helper since array search fits inline checks
 */
function in_all(string $needle, array $haystack): bool {
    return in_array($needle, $haystack, true);
}
