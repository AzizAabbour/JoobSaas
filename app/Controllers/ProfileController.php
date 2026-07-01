<?php

namespace App\Controllers;

use App\Services\AiService;
use App\Services\PdfExtractorService;

class ProfileController extends BaseController
{
    public function __construct()
    {
        $this->requireAuth();
    }

    public function index(): void
    {
        $userId = $_SESSION['user_id'];
        
        $stmt = $this->db()->prepare("SELECT * FROM profiles WHERE user_id = ?");
        $stmt->execute([$userId]);
        $profile = $stmt->fetch();

        $this->render('profile/index', [
            'title' => 'My Profile & CV - JobSaaS',
            'profile' => $profile
        ]);
    }

    public function update(): void
    {
        $userId = $_SESSION['user_id'];
        
        $fullName = trim($_POST['full_name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $skills = $_POST['skills'] ?? '';
        $experience = $_POST['experience'] ?? '';
        $education = $_POST['education'] ?? '';

        // Validate JSON fields if they are submitted as text/JSON strings
        if (is_string($skills)) {
            json_decode($skills);
            if (json_last_error() !== JSON_ERROR_NONE) {
                $skills = json_encode(array_filter(array_map('trim', explode(',', $skills))));
            }
        } else {
            $skills = json_encode($skills);
        }

        try {
            $stmt = $this->db()->prepare("
                UPDATE profiles 
                SET full_name = ?, phone = ?, address = ?, skills = ?, experience = ?, education = ? 
                WHERE user_id = ?
            ");
            $stmt->execute([$fullName, $phone, $address, $skills, $experience, $education, $userId]);

            $this->setFlash('success', 'Profile updated successfully.');
        } catch (\PDOException $e) {
            write_log('ERROR', 'Profile update failed: ' . $e->getMessage());
            $this->setFlash('error', 'Failed to update profile.');
        }

        $this->redirect('profile');
    }

    public function uploadCv(): void
    {
        $userId = $_SESSION['user_id'];

        if (!isset($_FILES['cv']) || $_FILES['cv']['error'] !== UPLOAD_ERR_OK) {
            $this->setFlash('error', 'Error uploading file. Please try again.');
            $this->redirect('profile');
        }

        $file = $_FILES['cv'];
        $fileName = $file['name'];
        $fileTmp = $file['tmp_name'];
        $fileSize = $file['size'];
        
        // Validate File Info
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $fileTmp);
        finfo_close($finfo);

        if ($mime !== 'application/pdf') {
            $this->setFlash('error', 'Only PDF CV files are supported.');
            $this->redirect('profile');
        }

        if ($fileSize > 10 * 1024 * 1024) { // 10MB
            $this->setFlash('error', 'File size exceeds limit of 10MB.');
            $this->redirect('profile');
        }

        // Generate safe unique name
        $safeName = 'cv_' . $userId . '_' . time() . '.pdf';
        $uploadPath = BASE_PATH . '/storage/cv/' . $safeName;

        if (move_uploaded_file($fileTmp, $uploadPath)) {
            try {
                // Extract text using PDF Extractor
                $extractor = new PdfExtractorService();
                $text = $extractor->extractText($uploadPath);

                // Save to database
                $stmt = $this->db()->prepare("UPDATE profiles SET cv_path = ?, cv_text = ? WHERE user_id = ?");
                $stmt->execute([$safeName, $text, $userId]);

                write_log('INFO', "CV uploaded and text extracted for user $userId", ['cv_path' => $safeName]);
                $this->setFlash('success', 'CV uploaded successfully! You can now parse details with AI.');
            } catch (\Exception $e) {
                // Remove file if failed
                if (file_exists($uploadPath)) {
                    unlink($uploadPath);
                }
                $this->setFlash('error', $e->getMessage());
            }
        } else {
            $this->setFlash('error', 'Failed to save CV file on server.');
        }

        $this->redirect('profile');
    }

    public function parseCv(): void
    {
        $userId = $_SESSION['user_id'];

        // Get CV Text
        $stmt = $this->db()->prepare("SELECT cv_text FROM profiles WHERE user_id = ?");
        $stmt->execute([$userId]);
        $profile = $stmt->fetch();

        if (!$profile || empty($profile['cv_text'])) {
            $this->json(['success' => false, 'message' => 'No CV text found. Please upload a CV first.'], 400);
        }

        try {
            $ai = new AiService($userId);
            
            $systemInstruction = "You are a recruitment parsing bot. Extract skills, experience, and education from raw CV text.
Return ONLY a valid JSON object matching this schema, without markdown code block fences (like ```json) and without any extra text.

{
  \"full_name\": \"Name\",
  \"phone\": \"Phone number\",
  \"address\": \"City, Country\",
  \"skills\": [\"Skill1\", \"Skill2\"],
  \"experience\": [
    {
      \"job_title\": \"Title\",
      \"company\": \"Company Name\",
      \"date_range\": \"Start - End Date\",
      \"achievements\": [\"Achievement 1\", \"Achievement 2\"]
    }
  ],
  \"education\": [
    {
      \"degree\": \"Degree Title\",
      \"institution\": \"University/School Name\",
      \"graduation_year\": \"Year\"
    }
  ]
}";

            $response = $ai->complete($profile['cv_text'], $systemInstruction);
            
            // Clean markdown blocks if AI returned them despite instructions
            $response = preg_replace('/^```(?:json)?\s+/i', '', $response);
            $response = preg_replace('/\s+```$/i', '', $response);
            $response = trim($response);

            $parsedData = json_decode($response, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                write_log('ERROR', 'AI response was not valid JSON: ' . $response);
                throw new \Exception("AI returned invalid JSON: " . json_last_error_msg());
            }

            // Save to profile
            $fullName = $parsedData['full_name'] ?? '';
            $phone = $parsedData['phone'] ?? '';
            $address = $parsedData['address'] ?? '';
            $skillsJson = json_encode($parsedData['skills'] ?? []);
            $experienceJson = json_encode($parsedData['experience'] ?? []);
            $educationJson = json_encode($parsedData['education'] ?? []);

            $updateStmt = $this->db()->prepare("
                UPDATE profiles 
                SET full_name = ?, phone = ?, address = ?, skills = ?, experience = ?, education = ? 
                WHERE user_id = ?
            ");
            $updateStmt->execute([$fullName, $phone, $address, $skillsJson, $experienceJson, $educationJson, $userId]);

            write_log('INFO', "AI CV parsing completed for user $userId");
            $this->json(['success' => true, 'message' => 'CV parsed successfully!', 'data' => $parsedData]);

        } catch (\Exception $e) {
            write_log('ERROR', 'AI CV parsing failed: ' . $e->getMessage());
            $this->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
