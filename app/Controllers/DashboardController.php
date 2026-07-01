<?php

namespace App\Controllers;

class DashboardController extends BaseController
{
    public function __construct()
    {
        $this->requireAuth();
    }

    public function index(): void
    {
        $userId = $_SESSION['user_id'];

        // Get key statistics
        $stats = $this->getStatsSummary($userId);

        // Fetch recent jobs
        $stmt = $this->db()->prepare("
            SELECT j.*, c.name AS company_name, j.match_score, a.status AS app_status
            FROM jobs j
            LEFT JOIN companies c ON j.company_id = c.id
            LEFT JOIN applications a ON a.job_id = j.id
            WHERE j.user_id = ?
            ORDER BY j.id DESC
            LIMIT 5
        ");
        $stmt->execute([$userId]);
        $recentJobs = $stmt->fetchAll();

        // Fetch activity logs
        $logStmt = $this->db()->prepare("
            SELECT level, message, created_at 
            FROM logs 
            WHERE user_id = ? 
            ORDER BY id DESC 
            LIMIT 8
        ");
        $logStmt->execute([$userId]);
        $activityLogs = $logStmt->fetchAll();

        $this->render('dashboard/index', [
            'title' => 'Dashboard - JobSaaS',
            'stats' => $stats,
            'recentJobs' => $recentJobs,
            'activityLogs' => $activityLogs
        ]);
    }

    public function analytics(): void
    {
        $userId = $_SESSION['user_id'];

        // Fetch status distribution
        $statusStmt = $this->db()->prepare("
            SELECT status, COUNT(*) as count 
            FROM applications 
            WHERE user_id = ? 
            GROUP BY status
        ");
        $statusStmt->execute([$userId]);
        $statusDist = $statusStmt->fetchAll();

        // Fetch match score distribution
        $scoreStmt = $this->db()->prepare("
            SELECT 
                SUM(CASE WHEN j.match_score < 50 THEN 1 ELSE 0 END) as low,
                SUM(CASE WHEN j.match_score >= 50 AND j.match_score < 80 THEN 1 ELSE 0 END) as mid,
                SUM(CASE WHEN j.match_score >= 80 THEN 1 ELSE 0 END) as high
            FROM applications a
            JOIN jobs j ON a.job_id = j.id
            WHERE a.user_id = ?
        ");
        $scoreStmt->execute([$userId]);
        $scoreDist = $scoreStmt->fetch();

        // Fetch sending history (past 7 days)
        $historyStmt = $this->db()->prepare("
            SELECT DATE(sent_at) as date, COUNT(*) as count 
            FROM emails e
            JOIN applications a ON e.application_id = a.id
            WHERE a.user_id = ? AND e.sent_at IS NOT NULL AND e.sent_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
            GROUP BY DATE(sent_at)
            ORDER BY DATE(sent_at) ASC
        ");
        $historyStmt->execute([$userId]);
        $historyData = $historyStmt->fetchAll();

        $this->render('analytics/index', [
            'title' => 'Analytics - JobSaaS',
            'statusDist' => $statusDist,
            'scoreDist' => $scoreDist,
            'historyData' => $historyData
        ]);
    }

    private function getStatsSummary(int $userId): array
    {
        $db = $this->db();
        
        // Total Jobs
        $stmt = $db->prepare("SELECT COUNT(*) FROM jobs WHERE user_id = ?");
        $stmt->execute([$userId]);
        $totalJobs = $stmt->fetchColumn();

        // Ready Applications (status = approved or pending_review with generated letter)
        $stmt = $db->prepare("SELECT COUNT(*) FROM applications WHERE user_id = ? AND status = 'approved'");
        $stmt->execute([$userId]);
        $readyApps = $stmt->fetchColumn();

        // Sent Applications
        $stmt = $db->prepare("SELECT COUNT(*) FROM applications WHERE user_id = ? AND status = 'sent'");
        $stmt->execute([$userId]);
        $sentApps = $stmt->fetchColumn();

        // Replied Applications (interviews/positive/negative)
        $stmt = $db->prepare("SELECT COUNT(*) FROM applications WHERE user_id = ? AND status IN ('replied_positive', 'replied_negative')");
        $stmt->execute([$userId]);
        $repliedApps = $stmt->fetchColumn();

        // Positive Replies (Interviews)
        $stmt = $db->prepare("SELECT COUNT(*) FROM applications WHERE user_id = ? AND status = 'replied_positive'");
        $stmt->execute([$userId]);
        $positiveReplies = $stmt->fetchColumn();

        // Average Match Score
        $stmt = $db->prepare("SELECT AVG(j.match_score) FROM applications a JOIN jobs j ON a.job_id = j.id WHERE a.user_id = ? AND j.match_score > 0");
        $stmt->execute([$userId]);
        $avgScore = round($stmt->fetchColumn() ?: 0);

        return [
            'total_jobs' => $totalJobs,
            'ready_apps' => $readyApps,
            'sent_apps' => $sentApps,
            'replied_apps' => $repliedApps,
            'positive_replies' => $positiveReplies,
            'avg_score' => $avgScore
        ];
    }
}
