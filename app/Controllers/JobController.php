<?php

namespace App\Controllers;

use App\Services\AiService;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class JobController extends BaseController
{
    public function __construct()
    {
        $this->requireAuth();
    }

    public function index(): void
    {
        $userId = $_SESSION['user_id'];
        
        // Fetch jobs with company names
        $stmt = $this->db()->prepare("
            SELECT j.*, c.name AS company_name 
            FROM jobs j 
            LEFT JOIN companies c ON j.company_id = c.id 
            WHERE j.user_id = ? 
            ORDER BY j.id DESC
        ");
        $stmt->execute([$userId]);
        $jobs = $stmt->fetchAll();

        // Fetch applications scores to show in index
        $appStmt = $this->db()->prepare("SELECT job_id, match_score, status FROM applications WHERE user_id = ?");
        $appStmt->execute([$userId]);
        $apps = [];
        foreach ($appStmt->fetchAll() as $app) {
            $apps[$app['job_id']] = [
                'score' => $app['match_score'],
                'status' => $app['status']
            ];
        }

        $this->render('jobs/index', [
            'title' => 'Jobs Board - JobSaaS',
            'jobs' => $jobs,
            'apps' => $apps
        ]);
    }

    public function show(int $id): void
    {
        $userId = $_SESSION['user_id'];
        
        // Fetch job
        $stmt = $this->db()->prepare("
            SELECT j.*, c.name AS company_name, c.website AS company_website
            FROM jobs j 
            LEFT JOIN companies c ON j.company_id = c.id 
            WHERE j.id = ? AND j.user_id = ?
        ");
        $stmt->execute([$id, $userId]);
        $job = $stmt->fetch();

        if (!$job) {
            $this->setFlash('error', 'Job not found.');
            $this->redirect('jobs');
        }

        // Fetch application for this job if exists
        $appStmt = $this->db()->prepare("SELECT * FROM applications WHERE job_id = ? AND user_id = ?");
        $appStmt->execute([$id, $userId]);
        $application = $appStmt->fetch() ?: null;

        $this->render('jobs/show', [
            'title' => e($job['title']) . ' - JobSaaS',
            'job' => $job,
            'application' => $application
        ]);
    }

    public function showCreate(): void
    {
        $userId = $_SESSION['user_id'];
        
        // Fetch companies for selection
        $stmt = $this->db()->prepare("SELECT id, name FROM companies WHERE user_id = ? ORDER BY name ASC");
        $stmt->execute([$userId]);
        $companies = $stmt->fetchAll();

        $selectedCompanyId = (int)($_GET['company_id'] ?? 0);

        $this->render('jobs/create', [
            'title' => 'Import / Add Job - JobSaaS',
            'companies' => $companies,
            'selectedCompanyId' => $selectedCompanyId
        ]);
    }

    public function create(): void
    {
        $userId = $_SESSION['user_id'];
        $title = trim($_POST['title'] ?? '');
        $companyId = !empty($_POST['company_id']) ? (int)$_POST['company_id'] : null;
        $url = trim($_POST['url'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $source = trim($_POST['source'] ?? 'Manual');

        if (empty($title)) {
            $this->setFlash('error', 'Job title is required.');
            $this->redirect('jobs/create');
        }

        // If URL is provided and description is empty, scrape URL
        if (!empty($url) && empty($description)) {
            try {
                $description = $this->scrapeJobPage($url);
                if (empty($source)) {
                    $source = parse_url($url, PHP_URL_HOST);
                }
            } catch (\Exception $e) {
                $this->setFlash('error', 'Failed to scrape job page: ' . $e->getMessage() . '. Please copy and paste the description manually.');
                $this->redirect('jobs/create');
            }
        }

        if (empty($description)) {
            $this->setFlash('error', 'Job description is required.');
            $this->redirect('jobs/create');
        }

        try {
            $stmt = $this->db()->prepare("
                INSERT INTO jobs (user_id, company_id, title, description, source, url)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$userId, $companyId, $title, $description, $source, $url]);

            $jobId = $this->db()->lastInsertId();
            
            // Auto initialize an application entry for tracking
            $appStmt = $this->db()->prepare("INSERT INTO applications (user_id, job_id) VALUES (?, ?)");
            $appStmt->execute([$userId, $jobId]);

            write_log('INFO', "Created job: $title", ['job_id' => $jobId]);
            $this->setFlash('success', 'Job added successfully! Start by running the AI Analysis.');
            $this->redirect("jobs/$jobId");

        } catch (\PDOException $e) {
            write_log('ERROR', 'Failed to save job: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to save job.');
            $this->redirect('jobs/create');
        }
    }

    public function analyze(int $id): void
    {
        $userId = $_SESSION['user_id'];
        
        $stmt = $this->db()->prepare("SELECT description FROM jobs WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        $job = $stmt->fetch();

        if (!$job) {
            $this->json(['success' => false, 'message' => 'Job not found.'], 404);
        }

        try {
            $ai = new AiService($userId);
            
            $systemInstruction = "You are a recruiting expert. Analyze the job description and extract core matching criteria.
Return ONLY a valid JSON object matching this schema, without markdown code block fences and without any extra text.

{
  \"skills\": [\"Skill1\", \"Skill2\"],
  \"experience\": \"Years or level of experience required\",
  \"education\": \"Degree or qualifications required\",
  \"languages\": \"Required languages, e.g., French (fluent), English (technical)\",
  \"keywords\": \"Key industrial terms and tech keywords\"
}";

            $response = $ai->complete($job['description'], $systemInstruction);
            
            // Clean fences
            $response = preg_replace('/^```(?:json)?\s+/i', '', $response);
            $response = preg_replace('/\s+```$/i', '', $response);
            $response = trim($response);

            $extracted = json_decode($response, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                write_log('ERROR', 'AI response for job analysis was not valid JSON: ' . $response);
                throw new \Exception("AI response could not be parsed: " . json_last_error_msg());
            }

            // Update job details
            $updateStmt = $this->db()->prepare("
                UPDATE jobs 
                SET skills = ?, experience = ?, education = ?, languages = ?, keywords = ? 
                WHERE id = ? AND user_id = ?
            ");
            $updateStmt->execute([
                json_encode($extracted['skills'] ?? []),
                $extracted['experience'] ?? '',
                $extracted['education'] ?? '',
                $extracted['languages'] ?? '',
                $extracted['keywords'] ?? '',
                $id,
                $userId
            ]);

            write_log('INFO', "AI job analysis completed for job ID: $id");
            $this->json(['success' => true, 'message' => 'Job description analyzed successfully!', 'data' => $extracted]);

        } catch (\Exception $e) {
            write_log('ERROR', 'AI job analysis failed: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function match(int $id): void
    {
        $userId = $_SESSION['user_id'];

        // Get CV profile details
        $profileStmt = $this->db()->prepare("SELECT skills, experience, education FROM profiles WHERE user_id = ?");
        $profileStmt->execute([$userId]);
        $profile = $profileStmt->fetch();

        // Get Job analysis details
        $jobStmt = $this->db()->prepare("SELECT title, skills, experience, education, languages, keywords FROM jobs WHERE id = ? AND user_id = ?");
        $jobStmt->execute([$id, $userId]);
        $job = $jobStmt->fetch();

        if (!$profile || empty($profile['skills'])) {
            $this->json(['success' => false, 'message' => 'Please upload and parse your CV in your Profile page before calculating match scores.'], 400);
        }

        if (!$job || empty($job['skills'])) {
            $this->json(['success' => false, 'message' => 'Please run AI analysis on the job description first.'], 400);
        }

        try {
            $ai = new AiService($userId);
            
            $systemInstruction = "You are a professional hiring matcher. Compare the Candidate's CV profile against the Job Requirement specs.
Calculate a suitability score between 0 and 100 based on core skills, work history relevance, education, and language alignment.
Provide a clear, brief explanation detailing key gaps or matches.
Return ONLY a valid JSON object matching this schema, without markdown code block fences and without any extra text.

{
  \"score\": 85,
  \"explanation\": \"Brief text explanation of why this score was given, highlighting strengths and missing requirements.\"
}";

            $prompt = "CANDIDATE PROFILE:\n" . json_encode($profile) . "\n\nJOB REQUIREMENTS:\n" . json_encode($job);
            $response = $ai->complete($prompt, $systemInstruction);

            // Clean fences
            $response = preg_replace('/^```(?:json)?\s+/i', '', $response);
            $response = preg_replace('/\s+```$/i', '', $response);
            $response = trim($response);

            $matchData = json_decode($response, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                write_log('ERROR', 'AI response for job match was not valid JSON: ' . $response);
                throw new \Exception("AI match engine response failed to parse.");
            }

            // Save to application
            $score = (int)($matchData['score'] ?? 0);
            $explanation = $matchData['explanation'] ?? '';

            $updateStmt = $this->db()->prepare("
                UPDATE applications 
                SET match_score = ?, match_explanation = ? 
                WHERE job_id = ? AND user_id = ?
            ");
            $updateStmt->execute([$score, $explanation, $id, $userId]);

            write_log('INFO', "Match score calculated for job $id: $score%");
            $this->json(['success' => true, 'score' => $score, 'explanation' => $explanation]);

        } catch (\Exception $e) {
            write_log('ERROR', 'Match calculation failed: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function delete(int $id): void
    {
        $userId = $_SESSION['user_id'];
        try {
            $stmt = $this->db()->prepare("DELETE FROM jobs WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $userId]);
            
            write_log('INFO', "Deleted job id $id", ['user_id' => $userId]);
            $this->setFlash('success', 'Job deleted successfully.');
        } catch (\PDOException $e) {
            write_log('ERROR', 'Failed to delete job: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to delete job.');
        }
        $this->redirect('jobs');
    }

    public function generateLetter(int $id): void
    {
        $userId = $_SESSION['user_id'];

        // Fetch Job
        $stmt = $this->db()->prepare("
            SELECT j.*, c.name AS company_name, c.about AS company_about, c.services AS company_services, c.values_list AS company_values, c.contact_info AS company_contact
            FROM jobs j 
            LEFT JOIN companies c ON j.company_id = c.id 
            WHERE j.id = ? AND j.user_id = ?
        ");
        $stmt->execute([$id, $userId]);
        $job = $stmt->fetch();

        // Fetch CV Profile
        $profileStmt = $this->db()->prepare("SELECT * FROM profiles WHERE user_id = ?");
        $profileStmt->execute([$userId]);
        $profile = $profileStmt->fetch();

        if (!$job) {
            $this->setFlash('error', 'Job not found.');
            $this->redirect('jobs');
        }

        if (!$profile || empty($profile['skills'])) {
            $this->setFlash('error', 'Please upload and parse your CV profile first.');
            $this->redirect("jobs/$id");
        }

        try {
            $ai = new AiService($userId);

            $systemInstruction = "You are a senior recruitment writer. Write a personalized motivation letter and an accompanying email cover message.
CRITICAL RULES:
1. NEVER invent experience, skills, degrees, or achievements. Use ONLY facts present in the Candidate CV profile.
2. If the Job Description is written in French, write the letter and email in French. If in English, write in English.
3. Keep the tone professional, engaging, and clear.
4. Output ONLY a valid JSON object matching the schema below, without markdown blocks and without extra text.

{
  \"letter_content\": \"The full text of the motivation letter. Format with appropriate paragraph double newlines \\n\\n. Start with date, subject, salutation, body paragraphs, and formal closing. Sign with the candidate's name.\",
  \"email_subject\": \"Subject line for the application email, e.g. Candidature - Technicien QHSE - John Doe\",
  \"email_body\": \"Short, polite cover email body requesting the reader to review the attached CV and motivation letter. Sign off with candidate's details.\"
}";

            $prompt = "CANDIDATE CV PROFILE:\n" . json_encode($profile) . "\n\nJOB REQUIREMENTS:\n" . json_encode($job);
            
            write_log('INFO', "Generating AI motivation letter for job ID $id", ['user_id' => $userId]);
            $response = $ai->complete($prompt, $systemInstruction);

            // Clean response fences
            $response = preg_replace('/^```(?:json)?\s+/i', '', $response);
            $response = preg_replace('/\s+```$/i', '', $response);
            $response = trim($response);

            $extracted = json_decode($response, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                write_log('ERROR', 'AI response for letter generator was not valid JSON: ' . $response);
                throw new \Exception("Failed to generate letter: AI response format error.");
            }

            $letterText = $extracted['letter_content'] ?? '';
            $emailSubject = $extracted['email_subject'] ?? '';
            $emailBody = $extracted['email_body'] ?? '';

            if (empty($letterText)) {
                throw new \Exception("AI generated empty letter content.");
            }

            // Save letter to DB
            $letterInsert = $this->db()->prepare("
                INSERT INTO letters (user_id, job_id, content) 
                VALUES (?, ?, ?)
            ");
            $letterInsert->execute([$userId, $id, $letterText]);
            $letterId = $this->db()->lastInsertId();

            // Retrieve or update Application
            $appSelect = $this->db()->prepare("SELECT id FROM applications WHERE job_id = ? AND user_id = ?");
            $appSelect->execute([$id, $userId]);
            $app = $appSelect->fetch();

            if ($app) {
                $appId = $app['id'];
                $appUpdate = $this->db()->prepare("
                    UPDATE applications 
                    SET letter_id = ?, status = 'pending_review' 
                    WHERE id = ?
                ");
                $appUpdate->execute([$letterId, $appId]);
            } else {
                $appInsert = $this->db()->prepare("
                    INSERT INTO applications (user_id, job_id, letter_id, status) 
                    VALUES (?, ?, ?, 'pending_review')
                ");
                $appInsert->execute([$userId, $id, $letterId]);
                $appId = $this->db()->lastInsertId();
            }

            // Create/Update email draft
            $emailSelect = $this->db()->prepare("SELECT id FROM emails WHERE application_id = ?");
            $emailSelect->execute([$appId]);
            $emailRow = $emailSelect->fetch();

            if ($emailRow) {
                $emailUpdate = $this->db()->prepare("
                    UPDATE emails 
                    SET subject = ?, body = ?, status = 'draft' 
                    WHERE id = ?
                ");
                $emailUpdate->execute([$emailSubject, $emailBody, $emailRow['id']]);
            } else {
                $emailInsert = $this->db()->prepare("
                    INSERT INTO emails (application_id, subject, body, status) 
                    VALUES (?, ?, ?, 'draft')
                ");
                $emailInsert->execute([$appId, $emailSubject, $emailBody]);
            }

            // Pre-generate the PDF for preview
            $pdfService = new \App\Services\PdfGeneratorService();
            $safePdfName = 'letter_' . $appId . '_' . time() . '.pdf';
            $pdfSavePath = BASE_PATH . '/storage/letters/' . $safePdfName;
            
            $pdfService->generateLetterPdf($letterText, $profile, $job, $pdfSavePath);

            // Update letter pdf path in DB
            $pdfUpdate = $this->db()->prepare("UPDATE letters SET pdf_path = ? WHERE id = ?");
            $pdfUpdate->execute([$safePdfName, $letterId]);

            write_log('INFO', "Application draft prepared successfully. App ID: $appId", ['user_id' => $userId]);
            $this->setFlash('success', 'Motivation letter and application email generated! Review them below.');
            $this->redirect("applications/$appId");

        } catch (\Exception $e) {
            write_log('ERROR', 'Letter generation failed: ' . $e->getMessage());
            $this->setFlash('error', 'Generation failed: ' . $e->getMessage());
            $this->redirect("jobs/$id");
        }
    }

    private function scrapeJobPage(string $url): string
    {
        $client = new Client([
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept'     => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8'
            ],
            'timeout' => 15.0,
            'verify' => false
        ]);

        try {
            $response = $client->get($url);
            $html = $response->getBody()->getContents();

            // Simple selectors cleaning
            $html = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $html);
            $html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
            $html = preg_replace('/<nav\b[^>]*>(.*?)<\/nav>/is', '', $html);
            $html = preg_replace('/<footer\b[^>]*>(.*?)<\/footer>/is', '', $html);

            $text = strip_tags($html);
            $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
            $text = preg_replace('/[ \t]+/', ' ', $text);
            $text = preg_replace('/\n\s*\n+/', "\n", $text);

            return substr(trim($text), 0, 15000);
        } catch (GuzzleException $e) {
            write_log('WARNING', "Scrape of job $url failed: " . $e->getMessage());
            throw new \Exception($e->getMessage());
        }
    }
}

