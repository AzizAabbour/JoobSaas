<?php

namespace App\Services;

use App\Database;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

class AiService
{
    private Client $client;
    private int $userId;

    public function __construct(int $userId)
    {
        $this->userId = $userId;
        $this->client = new Client([
            'timeout' => 45.0, // AI endpoints can be slow
        ]);
    }

    /**
     * Retrieves a configuration setting for the user
     */
    private function getSetting(string $key, ?string $default = null): ?string
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("SELECT setting_value FROM settings WHERE user_id = ? AND setting_key = ?");
        $stmt->execute([$this->userId, $key]);
        $row = $stmt->fetch();
        return $row ? $row['setting_value'] : $default;
    }

    /**
     * Unified interface to complete a prompt with optional system instructions
     */
    public function complete(string $prompt, string $systemInstruction = 'You are a helpful assistant.'): string
    {
        $provider = $this->getSetting('ai_provider', 'gemini');
        $apiKey = $this->getSetting($provider . '_api_key', '');

        if (empty($apiKey)) {
            write_log('ERROR', "AI Provider api key for '$provider' is missing.", ['user_id' => $this->userId]);
            throw new \Exception("AI API key for '$provider' is not configured. Please go to Settings to add it.");
        }

        switch (strtolower($provider)) {
            case 'openai':
                return $this->callOpenAi($apiKey, $prompt, $systemInstruction);
            case 'claude':
                return $this->callClaude($apiKey, $prompt, $systemInstruction);
            case 'openrouter':
                return $this->callOpenRouter($apiKey, $prompt, $systemInstruction);
            case 'gemini':
            default:
                return $this->callGemini($apiKey, $prompt, $systemInstruction);
        }
    }

    private function callOpenAi(string $apiKey, string $prompt, string $systemInstruction): string
    {
        try {
            $response = $this->client->post('https://api.openai.com/v1/chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type'  => 'application/json',
                ],
                'json' => [
                    'model' => 'gpt-4o-mini',
                    'messages' => [
                        ['role' => 'system', 'content' => $systemInstruction],
                        ['role' => 'user', 'content' => $prompt]
                    ],
                    'temperature' => 0.2
                ]
            ]);

            $body = json_decode($response->getBody()->getContents(), true);
            return $body['choices'][0]['message']['content'] ?? '';
        } catch (GuzzleException $e) {
            write_log('ERROR', 'OpenAI API call failed: ' . $e->getMessage());
            throw new \Exception('OpenAI Error: ' . $e->getMessage());
        }
    }

    private function callClaude(string $apiKey, string $prompt, string $systemInstruction): string
    {
        try {
            $response = $this->client->post('https://api.anthropic.com/v1/messages', [
                'headers' => [
                    'x-api-key'         => $apiKey,
                    'anthropic-version' => '2023-06-01',
                    'Content-Type'      => 'application/json',
                ],
                'json' => [
                    'model' => 'claude-3-haiku-20240307',
                    'max_tokens' => 2000,
                    'system' => $systemInstruction,
                    'messages' => [
                        ['role' => 'user', 'content' => $prompt]
                    ],
                    'temperature' => 0.2
                ]
            ]);

            $body = json_decode($response->getBody()->getContents(), true);
            return $body['content'][0]['text'] ?? '';
        } catch (GuzzleException $e) {
            write_log('ERROR', 'Claude API call failed: ' . $e->getMessage());
            throw new \Exception('Claude Error: ' . $e->getMessage());
        }
    }

    private function callOpenRouter(string $apiKey, string $prompt, string $systemInstruction): string
    {
        try {
            $response = $this->client->post('https://openrouter.ai/api/v1/chat/completions', [
                'headers' => [
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Content-Type'  => 'application/json',
                ],
                'json' => [
                    'model' => 'google/gemini-2.5-flash',
                    'messages' => [
                        ['role' => 'system', 'content' => $systemInstruction],
                        ['role' => 'user', 'content' => $prompt]
                    ],
                    'temperature' => 0.2
                ]
            ]);

            $body = json_decode($response->getBody()->getContents(), true);
            return $body['choices'][0]['message']['content'] ?? '';
        } catch (GuzzleException $e) {
            write_log('ERROR', 'OpenRouter API call failed: ' . $e->getMessage());
            throw new \Exception('OpenRouter Error: ' . $e->getMessage());
        }
    }

    private function callGemini(string $apiKey, string $prompt, string $systemInstruction): string
    {
        try {
            $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . $apiKey;
            
            $response = $this->client->post($url, [
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'contents' => [
                        [
                            'parts' => [
                                ['text' => $systemInstruction . "\n\nUser Input:\n" . $prompt]
                            ]
                        ]
                    ],
                    'generationConfig' => [
                        'temperature' => 0.2
                    ]
                ]
            ]);

            $body = json_decode($response->getBody()->getContents(), true);
            return $body['candidates'][0]['content']['parts'][0]['text'] ?? '';
        } catch (GuzzleException $e) {
            write_log('ERROR', 'Gemini API call failed: ' . $e->getMessage());
            throw new \Exception('Gemini Error: ' . $e->getMessage());
        }
    }
}
