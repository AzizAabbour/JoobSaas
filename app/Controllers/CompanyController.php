<?php

namespace App\Controllers;

use App\Services\AiService;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class CompanyController extends BaseController
{
    public function __construct()
    {
        $this->requireAuth();
    }

    public function index(): void
    {
        $userId = $_SESSION['user_id'];
        $stmt = $this->db()->prepare("SELECT * FROM companies WHERE user_id = ? ORDER BY id DESC");
        $stmt->execute([$userId]);
        $companies = $stmt->fetchAll();

        $this->render('companies/index', [
            'title' => 'Companies Directory - JobSaaS',
            'companies' => $companies
        ]);
    }

    public function show(int $id): void
    {
        $userId = $_SESSION['user_id'];
        $stmt = $this->db()->prepare("SELECT * FROM companies WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        $company = $stmt->fetch();

        if (!$company) {
            $this->setFlash('error', 'Company not found.');
            $this->redirect('companies');
        }

        // Fetch associated jobs
        $jobStmt = $this->db()->prepare("SELECT * FROM jobs WHERE company_id = ? AND user_id = ?");
        $jobStmt->execute([$id, $userId]);
        $jobs = $jobStmt->fetchAll();

        $this->render('companies/show', [
            'title' => e($company['name']) . ' - JobSaaS',
            'company' => $company,
            'jobs' => $jobs
        ]);
    }

    public function showAnalyze(): void
    {
        $this->render('companies/analyze', ['title' => 'Analyze Company - JobSaaS']);
    }

    public function analyze(): void
    {
        $userId = $_SESSION['user_id'];
        $name = trim($_POST['name'] ?? '');
        $url = trim($_POST['website'] ?? '');

        if (empty($name) || empty($url)) {
            $this->setFlash('error', 'Company name and website URL are required.');
            $this->redirect('companies/analyze');
        }

        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            $this->setFlash('error', 'Please enter a valid website URL.');
            $this->redirect('companies/analyze');
        }

        try {
            // Step 1: Crawl website homepage
            $html = $this->crawlWebsite($url);
            $cleanText = $this->cleanHtml($html);

            // Step 2: Use AI to extract profile information
            $ai = new AiService($userId);
            
            $systemInstruction = "You are a corporate research assistant. Analyze the company website content and extract key company details.
Return ONLY a valid JSON object matching this schema, without markdown code block fences and without any extra text.

{
  \"about\": \"Detailed summary of the company description\",
  \"services\": \"List of key products or services\",
  \"values_list\": \"Core corporate values, goals, or mission statement\",
  \"careers\": \"Information about their careers page, hiring policies or employee benefits if present\",
  \"contact_info\": \"Email address or phone number for job applications / contact\",
  \"keywords\": \"Comma-separated list of key industrial terms and technologies relating to this business\"
}";

            $prompt = "Analyze this crawled text for company: $name\nURL: $url\n\nText Content:\n$cleanText";
            $response = $ai->complete($prompt, $systemInstruction);

            // Clean response fences
            $response = preg_replace('/^```(?:json)?\s+/i', '', $response);
            $response = preg_replace('/\s+```$/i', '', $response);
            $response = trim($response);

            $extracted = json_decode($response, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                write_log('ERROR', 'AI response for company analysis was not valid JSON: ' . $response);
                throw new \Exception("AI response could not be parsed: " . json_last_error_msg());
            }

            // Step 3: Save to database
            $stmt = $this->db()->prepare("
                INSERT INTO companies (user_id, name, website, about, services, values_list, careers, contact_info, keywords)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $userId,
                $name,
                $url,
                $extracted['about'] ?? '',
                $extracted['services'] ?? '',
                $extracted['values_list'] ?? '',
                $extracted['careers'] ?? '',
                $extracted['contact_info'] ?? '',
                $extracted['keywords'] ?? ''
            ]);

            $companyId = $this->db()->lastInsertId();
            write_log('INFO', "Company $name ($url) analyzed and saved.", ['company_id' => $companyId]);

            $this->setFlash('success', 'Company analyzed successfully!');
            $this->redirect("companies/$companyId");

        } catch (\Exception $e) {
            write_log('ERROR', 'Company analysis failed: ' . $e->getMessage());
            $this->setFlash('error', 'Analysis failed: ' . $e->getMessage());
            $this->redirect('companies/analyze');
        }
    }

    public function delete(int $id): void
    {
        $userId = $_SESSION['user_id'];
        try {
            $stmt = $this->db()->prepare("DELETE FROM companies WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $userId]);
            
            write_log('INFO', "Deleted company id $id", ['user_id' => $userId]);
            $this->setFlash('success', 'Company deleted successfully.');
        } catch (\PDOException $e) {
            write_log('ERROR', 'Failed to delete company: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to delete company.');
        }
        $this->redirect('companies');
    }

    /**
     * Fetch HTML using Guzzle client
     */
    private function crawlWebsite(string $url): string
    {
        $client = new Client([
            'headers' => [
                'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                'Accept'     => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/webp,*/*;q=0.8'
            ],
            'timeout' => 15.0,
            'verify' => false // Bypass SSL errors common in local/shared environments
        ]);

        try {
            $response = $client->get($url);
            return $response->getBody()->getContents();
        } catch (GuzzleException $e) {
            write_log('WARNING', "Crawl of $url failed: " . $e->getMessage());
            throw new \Exception("Could not fetch the website page. The server might be blocking automated requests or is offline. Detail: " . $e->getMessage());
        }
    }

    /**
     * Clean raw HTML to extract readable text
     */
    private function cleanHtml(string $html): string
    {
        // Remove style & script tags contents
        $html = preg_replace('/<style\b[^>]*>(.*?)<\/style>/is', '', $html);
        $html = preg_replace('/<script\b[^>]*>(.*?)<\/script>/is', '', $html);
        $html = preg_replace('/<nav\b[^>]*>(.*?)<\/nav>/is', '', $html);
        $html = preg_replace('/<footer\b[^>]*>(.*?)<\/footer>/is', '', $html);

        // Strip HTML Tags
        $text = strip_tags($html);
        
        // Clean whitespaces
        $text = html_entity_decode($text, ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/\n\s*\n+/', "\n", $text);

        // Limit characters to avoid token bloating
        return substr(trim($text), 0, 10000);
    }
}
