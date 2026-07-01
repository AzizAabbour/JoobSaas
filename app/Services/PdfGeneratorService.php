<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;

class PdfGeneratorService
{
    /**
     * Generate motivation letter PDF from HTML content
     * 
     * @param string $letterText Raw plain text of the motivation letter
     * @param array $candidate Candidate profile info
     * @param array $company Target company info
     * @param string $savePath Target file path to write PDF
     * @return bool
     */
    public function generateLetterPdf(string $letterText, array $candidate, array $company, string $savePath): bool
    {
        $options = new Options();
        $options->set('defaultFont', 'Helvetica');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        
        $dompdf = new Dompdf($options);

        // Convert newlines in letter text to HTML paragraphs safely
        $paragraphs = array_filter(array_map('trim', explode("\n", $letterText)));
        $bodyHtml = '';
        foreach ($paragraphs as $para) {
            if (empty($para)) continue;
            // Detect if it looks like an address header, subject, or signature to style it accordingly
            if (strpos($para, 'Objet :') === 0 || strpos($para, 'Subject:') === 0) {
                $bodyHtml .= "<p class='subject'><strong>" . e($para) . "</strong></p>";
            } elseif (count(explode(',', $para)) == 2 && strlen($para) < 40 && strpos($para, 'le ') !== false) {
                // E.g. "Paris, le 12 Mars 2026"
                $bodyHtml .= "<p class='date'>" . e($para) . "</p>";
            } else {
                $bodyHtml .= "<p class='content-paragraph'>" . e($para) . "</p>";
            }
        }

        // Build elegant professional print stylesheet
        $html = "
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset='utf-8'>
            <style>
                body {
                    font-family: 'Helvetica Neue', 'Helvetica', 'Arial', sans-serif;
                    font-size: 11pt;
                    line-height: 1.5;
                    color: #222222;
                    margin: 0;
                    padding: 0;
                }
                .container {
                    padding: 15px;
                }
                .sender-info {
                    float: left;
                    width: 50%;
                    margin-bottom: 25px;
                }
                .recipient-info {
                    float: right;
                    width: 45%;
                    margin-top: 30px;
                    margin-bottom: 25px;
                    text-align: left;
                }
                .clear {
                    clear: both;
                }
                .date {
                    text-align: right;
                    margin-top: 15px;
                    margin-bottom: 20px;
                    font-style: italic;
                }
                .subject {
                    margin-top: 20px;
                    margin-bottom: 20px;
                    border-bottom: 1px solid #dddddd;
                    padding-bottom: 5px;
                }
                .content-paragraph {
                    margin-bottom: 15px;
                    text-align: justify;
                }
                .signature-block {
                    margin-top: 40px;
                }
            </style>
        </head>
        <body>
            <div class='container'>
                <!-- Header details can be parsed or rendered inline -->
                <div class='clear'></div>
                
                <div class='letter-body'>
                    $bodyHtml
                </div>
            </div>
        </body>
        </html>
        ";

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $output = $dompdf->output();
        return file_put_contents($savePath, $output) !== false;
    }
}
