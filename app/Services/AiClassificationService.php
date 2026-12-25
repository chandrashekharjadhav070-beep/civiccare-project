<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AiClassificationService
{
    public function classify(string $title, string $description, array $availableCategories): array
    {
        $categoryList = implode(', ', $availableCategories);
        $prompt = "You are a civic and campus complaint classification assistant. "
            . "Given the complaint below, choose the SINGLE best matching category from this exact list: [{$categoryList}]. "
            . "Also choose a priority: Low, Medium, or High, and give a 1-sentence reason. "
            . "Return ONLY valid JSON with keys: category, priority, reason.\n\n"
            . "Title: {$title}\n"
            . "Description: {$description}";

        $geminiKey = trim((string) env('GEMINI_API_KEY', ''));
        $lastError = null;

        if ($geminiKey !== '') {
            $result = $this->callGemini($geminiKey, $prompt, $availableCategories, $lastError);
            if ($result !== null) {
                return $result;
            }
        }

        $openaiKey = trim((string) env('OPENAI_API_KEY', ''));
        if ($openaiKey !== '') {
            $result = $this->callOpenAI($openaiKey, $prompt, $availableCategories, $lastError);
            if ($result !== null) {
                return $result;
            }
        }

        return $this->fallbackClassify($title . ' ' . $description, $availableCategories, $lastError);
    }

    private function callGemini(string $apiKey, string $prompt, array $availableCategories, ?string &$lastError): ?array
    {
        try {
            $model = trim((string) env('GEMINI_MODEL', 'gemini-2.5-flash'));
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent";

            $client = Http::timeout(15)->withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
            ]);

            if (env('APP_ENV') === 'local') {
                $client = $client->withoutVerifying();
            }

            $response = $client->post($url, [
                'contents' => [
                    ['parts' => [['text' => $prompt]]]
                ],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'temperature' => 0.2,
                ],
            ]);

            if ($response->successful()) {
                $rawText = $response->json('candidates.0.content.parts.0.text', '');
                return $this->parseAiJson($rawText, $availableCategories, "Google Gemini API ({$model})");
            }

            $lastError = 'Gemini HTTP ' . $response->status() . ': ' . ($response->json('error.message') ?? $response->body());
            Log::warning($lastError);
        } catch (\Throwable $e) {
            $lastError = 'Gemini exception: ' . $e->getMessage();
            Log::warning($lastError);
        }

        return null;
    }

    private function callOpenAI(string $apiKey, string $prompt, array $availableCategories, ?string &$lastError): ?array
    {
        try {
            $client = Http::timeout(15)->withToken($apiKey);
            if (env('APP_ENV') === 'local') {
                $client = $client->withoutVerifying();
            }

            $response = $client->post('https://api.openai.com/v1/chat/completions', [
                'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => 'Return only valid JSON with keys: category, priority, reason.'],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => 0.2,
            ]);

            if ($response->successful()) {
                $rawText = $response->json('choices.0.message.content', '');
                return $this->parseAiJson($rawText, $availableCategories, 'OpenAI API');
            }

            $lastError = 'OpenAI HTTP ' . $response->status();
        } catch (\Throwable $e) {
            $lastError = 'OpenAI exception: ' . $e->getMessage();
        }

        return null;
    }

    private function parseAiJson(string $rawText, array $availableCategories, string $source): ?array
    {
        $clean = trim(preg_replace('/^```json|```$/m', '', $rawText));
        $data = json_decode($clean, true);

        if (!is_array($data) || empty($data['category'])) {
            return null;
        }

        $matchedCategory = $availableCategories[0] ?? 'General Public Utility';
        foreach ($availableCategories as $cat) {
            if (strcasecmp($cat, trim($data['category'])) === 0) {
                $matchedCategory = $cat;
                break;
            }
        }

        $priority = in_array($data['priority'] ?? '', ['Low', 'Medium', 'High'], true)
            ? $data['priority']
            : 'Medium';

        return [
            'category' => $matchedCategory,
            'priority' => $priority,
            'reason' => $data['reason'] ?? 'Classified automatically based on complaint details.',
            'source' => $source,
        ];
    }

    private function fallbackClassify(string $text, array $availableCategories, ?string $lastError): array
    {
        $lower = strtolower($text);

        $rules = [
            'Water Supply & Drainage' => ['water', 'pipe', 'leak', 'drain', 'sewage', 'tap', 'flood', 'gutter'],
            'Roads & Infrastructure' => ['road', 'pothole', 'bridge', 'footpath', 'highway', 'asphalt', 'crack'],
            'Electricity & Streetlights' => ['electric', 'power', 'light', 'streetlight', 'transformer', 'wire', 'outage', 'blackout'],
            'Sanitation & Waste Management' => ['garbage', 'waste', 'trash', 'dustbin', 'clean', 'smell', 'dump', 'sanitation'],
            'Public Safety & Traffic' => ['traffic', 'signal', 'accident', 'police', 'unsafe', 'theft', 'crime', 'parking'],
            'Healthcare & Public Hygiene' => ['hospital', 'clinic', 'mosquito', 'dengue', 'medicine', 'health', 'hygiene'],
        ];

        $bestCategory = $availableCategories[0] ?? 'General Public Utility';
        $bestScore = 0;

        foreach ($rules as $category => $keywords) {
            $score = 0;
            foreach ($keywords as $word) {
                if (str_contains($lower, $word)) {
                    $score++;
                }
            }
            if ($score > $bestScore && in_array($category, $availableCategories, true)) {
                $bestScore = $score;
                $bestCategory = $category;
            }
        }

        $urgentWords = ['urgent', 'emergency', 'accident', 'fire', 'spark', 'flood', 'broken', 'danger', 'outage'];
        $priority = 'Medium';
        foreach ($urgentWords as $uw) {
            if (str_contains($lower, $uw)) {
                $priority = 'High';
                break;
            }
        }

        return [
            'category' => $bestCategory,
            'priority' => $priority,
            'reason' => $lastError
                ? "Fallback used ({$lastError})"
                : 'Suggested via local keyword fallback.',
            'source' => 'Local Fallback',
        ];
    }
}