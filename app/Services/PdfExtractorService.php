<?php

namespace App\Services;

use Exception;
use Smalot\PdfParser\Parser;

class PdfExtractorService
{
    /**
     * Parse a PDF file and return its textual content
     * 
     * @param string $filePath Absolute path to the PDF file
     * @return string Extracted text
     * @throws Exception
     */
    public function extractText(string $filePath): string
    {
        if (!file_exists($filePath)) {
            throw new Exception("File not found: " . $filePath);
        }

        try {
            $parser = new Parser();
            $pdf = $parser->parseFile($filePath);
            $text = $pdf->getText();
            
            // Clean up basic whitespace issues
            $text = preg_replace('/[ \t]+/', ' ', $text);
            $text = preg_replace('/\n\s*\n+/', "\n\n", $text);
            
            return trim($text);
        } catch (Exception $e) {
            write_log('ERROR', 'PDF extraction failed: ' . $e->getMessage(), ['file' => $filePath]);
            throw new Exception("Failed to extract text from PDF. The file might be corrupted, password protected, or scanned. Detail: " . $e->getMessage());
        }
    }
}
