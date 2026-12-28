<?php

namespace App\Services;

use App\Models\Patient;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class GeminiAiService
{
    public function analyzeMeal(
        Patient $patient,
        string $mealType,
        ?string $foodText = null,
        ?string $imageBase64 = null,
        ?string $mimeType = null,
        string $language = 'en'
    ): array {
        $isKid = $patient->ui_mode === 'kids';
        $tone = $isKid
            ? 'warm, playful, encouraging, very simple words suitable for a child (max 2 short sentences)'
            : 'clear, supportive, practical clinical nutrition advice (max 3 sentences)';

        $langName = $language === 'ar' ? 'Arabic (simple Jordanian/modern standard)' : 'English';

        $prompt = implode("\n", [
            'You are a strict nutrition assistant inside a diabetes and weight management app called Tawazun.',
            "First, check if the provided input is actually an edible food, drink, or real meal for {$mealType}.",
            'Patient profile:',
            '- Mode: ' . $patient->ui_mode,
            '- Health condition: ' . ($patient->health_condition ?? 'general'),
            '- Diabetes type: ' . ($patient->diabetes_type ?? 'none'),
            '- Daily calorie goal: ' . ($patient->daily_calorie_goal ?? 'not set'),
            '- Daily carb goal (g): ' . ($patient->daily_carb_goal ?? 'not set'),
            $foodText ? "- Meal input: {$foodText}" : '- Meal input: Analyze the attached photo.',
            'Strict Rules:',
            '1. If the text or photo is NOT real edible food/drink (for example: gibberish, random letters, objects, electronics, cars, people, animals, general questions, or non-food items), you MUST return "is_food": false, set all numbers to 0, set "food_name": "", and write a polite short message in "ai_advice" stating that you only analyze real food and drinks.',
            '2. If it IS real food/drink, set "is_food": true and estimate realistic nutritional values for ONE standard serving (do NOT output 0 unless it is plain water).',
            '3. safety_badge must be "green" (low glycemic/balanced), "yellow" (moderate carbs/portion control needed), or "red" (high sugar/junk food).',
            "4. Write ai_advice strictly in {$langName} using a {$tone} tone. Never prescribe or change insulin doses.",
            '5. Return ONLY a single valid JSON object with no markdown or extra text.',
            'Valid food example:',
            '{"is_food":true,"food_name":"2 Boiled Eggs with Bread","calories":290,"carbs_grams":22.5,"sugar_grams":2.0,"glycemic_index":52,"safety_badge":"green","ai_advice":"Great protein breakfast!"}',
            'Non-food example:',
            '{"is_food":false,"food_name":"","calories":0,"carbs_grams":0,"sugar_grams":0,"glycemic_index":0,"safety_badge":"red","ai_advice":"Oops! That does not look like food. Please enter a meal or upload a food photo."}',
        ]);

        return $this->requestJson($prompt, $imageBase64, $mimeType);
    }

    public function generateDoctorBrief(Patient $patient, array $stats, string $language = 'en'): array
    {
        $langName = $language === 'ar' ? 'Arabic' : 'English';
        $statsJson = json_encode($stats, JSON_UNESCAPED_UNICODE);

        $prompt = implode("\n", [
            'You are a clinical decision-support assistant preparing a pre-visit summary for a physician.',
            'Do not diagnose or prescribe; only highlight observed patterns from the patient logs.',
            'Patient info: ' . json_encode([
                'ui_mode' => $patient->ui_mode,
                'health_condition' => $patient->health_condition,
                'diabetes_type' => $patient->diabetes_type,
                'hba1c_latest' => $patient->hba1c_latest,
                'current_weight' => $patient->current_weight,
                'target_glucose' => $patient->target_glucose,
            ], JSON_UNESCAPED_UNICODE),
            'Last 14 days metrics: ' . $statsJson,
            "Respond in {$langName}. Return ONLY valid JSON with this exact schema:",
            '{"summary": "string", "trends": ["string"], "risk_flags": ["string"], "suggested_discussion_points": ["string"]}',
        ]);

        return $this->requestJson($prompt);
    }

    public function generateGuardianWeeklySummary(Patient $patient, array $stats, string $language = 'en'): array
    {
        $langName = $language === 'ar' ? 'Arabic (warm and easy for parents)' : 'English';
        $statsJson = json_encode($stats, JSON_UNESCAPED_UNICODE);

        $prompt = implode("\n", [
            'You are a supportive pediatric health assistant writing a 7-day progress summary for a parent.',
            'Keep it reassuring, clear, and practical. Never prescribe medication changes.',
            'Child info: ' . json_encode([
                'health_condition' => $patient->health_condition,
                'diabetes_type' => $patient->diabetes_type,
                'daily_carb_goal' => $patient->daily_carb_goal,
                'target_glucose' => $patient->target_glucose,
            ], JSON_UNESCAPED_UNICODE),
            'Last 7 days metrics: ' . $statsJson,
            "Respond in {$langName}. Return ONLY valid JSON with this exact schema:",
            '{"summary": "string", "highlights": ["string"], "watch_outs": ["string"], "actionable_tips": ["string"]}',
        ]);

        return $this->requestJson($prompt);
    }

    public function generateGuardianDailySummary(
        Patient $patient,
        array $snapshot,
        array $alerts
    ): array {
        $payload = json_encode([
            'child_name' => $patient->user?->name ?? 'Child',
            'diabetes_type' => $patient->diabetes_type,
            'insulin_regimen' => $patient->insulin_regimen,
            'target_glucose' => $patient->target_glucose ?? 110,
            'daily_carb_goal' => $patient->daily_carb_goal,
            'daily_calorie_goal' => $patient->daily_calorie_goal,
            'snapshot' => $snapshot,
            'detected_alerts' => $alerts,
        ], JSON_UNESCAPED_UNICODE);

        $prompt = implode("\n", [
            'You are a caring pediatric diabetes assistant writing an End-of-Day report for a parent inside the Tawazun app.',
            'Summarize what the child did today across blood glucose checks, meals/carbs, insulin doses, and daily progress.',
            'Highlight any safety alerts gently and clearly. Never diagnose or instruct insulin dose changes; advise consulting their doctor for dose adjustments.',
            'If there are zero logs today, kindly state that nothing was logged yet and suggest a friendly reminder for tomorrow.',
            'Daily data: ' . $payload,
            'Respond strictly in clear, warm English.',
            'overall_status MUST be one of: "great", "watch", "attention".',
            'Return ONLY a single valid JSON object with this exact schema and no markdown:',
            '{"headline":"string","overall_status":"great","day_recap":"string","highlights":["string"],"alerts_explained":["string"],"tomorrow_tips":["string"]}',
        ]);

        return $this->requestJson($prompt);
    }

    public function designHeroAvatar(
        string $heroName,
        ?string $customPrompt = null,
        array $defaults = []
    ): array {
        $gender = $defaults['gender'] ?? 'boy';
        $hairColor = $defaults['hair_color'] ?? 'black';
        $eyeColor = $defaults['eye_color'] ?? 'blue';
        $outfit = $defaults['outfit'] ?? 'superhero';

        $prompt = implode("\n", [
            'You are a creative 2D RPG character designer for a kids game called Tawazun.',
            "Hero name: {$heroName}",
            $customPrompt
                ? "Kid custom description: {$customPrompt}"
                : "Selected options: gender={$gender}, hair={$hairColor}, eyes={$eyeColor}, outfit={$outfit}",
            'Design vibrant, kid-safe 2D RPG colors and gear that strictly match the description.',
            'Allowed hair_style: short, spiky, long, bob, twin_tails',
            'Allowed headgear: none, wizard_hat, crown, helmet, headband, hood, cat_ears, visor',
            'Allowed accessory: none, wand, shield, sword, bow, star_staff, cape_wings',
            'Return ONLY valid JSON with these exact keys and valid 6-digit hex colors (#RRGGBB):',
            '{"hero_title":"<2-4 word title>","skin_hex":"#RRGGBB","hair_hex":"#RRGGBB","hair_style":"<allowed>","eye_hex":"#RRGGBB","suit_hex":"#RRGGBB","cape_hex":"#RRGGBB","accent_hex":"#RRGGBB","headgear":"<allowed>","accessory":"<allowed>"}',
        ]);

        return $this->requestJson($prompt);
    }

    private function requestJson(
        string $prompt,
        ?string $imageBase64 = null,
        ?string $mimeType = null
    ): array {
        @set_time_limit(120);

        $apiKey = config('services.gemini.key');
        $configuredModel = config('services.gemini.model', 'gemini-3.5-flash-lite');
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');
        $hasImage = (bool) ($imageBase64 && $mimeType);

        $lastError = 'Gemini request failed.';
        $lastStatus = 503;

        if ($apiKey) {
            $parts = [['text' => $prompt]];
            if ($hasImage) {
                $parts[] = [
                    'inline_data' => [
                        'mime_type' => $mimeType,
                        'data' => $imageBase64,
                    ],
                ];
            }

            $genModels = array_values(array_unique(array_filter([
                'gemini-3.5-flash-lite',
                $configuredModel !== 'gemini-4-hydrogen' ? $configuredModel : null,
            ])));

            foreach ($genModels as $model) {
                try {
                    $response = Http::withoutVerifying()
                        ->connectTimeout(8)
                        ->timeout(35)
                        ->withOptions(['force_ip_resolve' => 'v4'])
                        ->withHeaders([
                            'Content-Type' => 'application/json',
                            'x-goog-api-key' => $apiKey,
                        ])
                        ->post("{$baseUrl}/models/{$model}:generateContent", [
                            'contents' => [['parts' => $parts]],
                            'generationConfig' => [
                                'temperature' => 0.3,
                                'responseMimeType' => 'application/json',
                            ],
                        ]);

                    if ($response->successful()) {
                        $rawText = (string) $response->json('candidates.0.content.parts.0.text', '');
                        $decoded = $this->decodeJsonObject($rawText);
                        if (is_array($decoded)) {
                            return $decoded;
                        }
                        $lastError = 'Failed to parse JSON from Gemini generateContent.';
                    } else {
                        $lastStatus = $response->status();
                        $lastError = $response->json('error.message') ?? ('Gemini HTTP ' . $lastStatus);
                        Log::warning("Gemini generateContent ({$model}) failed", [
                            'status' => $lastStatus,
                            'error' => $lastError,
                        ]);
                    }
                } catch (Throwable $e) {
                    $lastError = $e->getMessage();
                    Log::warning("Gemini generateContent ({$model}) exception: " . $lastError);
                }
            }

            if (! in_array($lastStatus, [401, 403], true)) {
                $interactionModels = array_values(array_unique(array_filter([
                    'gemini-3.5-flash-lite',
                    $configuredModel,
                    'gemini-4-hydrogen',
                ])));

                foreach ($interactionModels as $model) {
                    $interaction = $this->requestViaInteractions(
                        $baseUrl,
                        $apiKey,
                        $model,
                        $prompt,
                        $imageBase64,
                        $mimeType
                    );

                    if (is_array($interaction['data'])) {
                        return $interaction['data'];
                    }

                    $lastError = $interaction['error'] ?? $lastError;
                    $lastStatus = $interaction['status'] ?: 503;
                    Log::warning("Gemini Interactions ({$model}) failed", [
                        'status' => $lastStatus,
                        'error' => $lastError,
                    ]);
                }
            }
        } else {
            $lastError = 'GEMINI_API_KEY is not configured in .env.';
        }

        if (! $hasImage) {
            $ollamaResult = $this->requestJsonFromOllama($prompt);
            if (is_array($ollamaResult)) {
                return $ollamaResult;
            }
        }

        throw new RuntimeException($lastError, $lastStatus);
    }

    private function requestViaInteractions(
        string $baseUrl,
        string $apiKey,
        string $model,
        string $prompt,
        ?string $imageBase64 = null,
        ?string $mimeType = null
    ): array {
        $input = ($imageBase64 && $mimeType)
            ? [
                ['type' => 'text', 'text' => $prompt],
                ['type' => 'image', 'data' => $imageBase64, 'mime_type' => $mimeType],
            ]
            : $prompt;

        try {
            $response = Http::withoutVerifying()
                ->connectTimeout(8)
                ->timeout(35)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'x-goog-api-key' => $apiKey,
                ])
                ->post("{$baseUrl}/interactions", [
                    'model' => $model,
                    'input' => $input,
                ]);
        } catch (Throwable $e) {
            return ['data' => null, 'error' => $e->getMessage(), 'status' => 503];
        }

        if ($response->failed()) {
            return [
                'data' => null,
                'error' => $response->json('error.message') ?? ('Gemini Interactions HTTP ' . $response->status()),
                'status' => $response->status(),
            ];
        }

        $rawText = $this->extractInteractionsText($response->json());
        $decoded = $rawText !== '' ? $this->decodeJsonObject($rawText) : null;

        if (is_array($decoded)) {
            return ['data' => $decoded, 'error' => null, 'status' => 200];
        }

        return [
            'data' => null,
            'error' => 'Unparseable Interactions output: ' . substr($rawText ?: $response->body(), 0, 200),
            'status' => 502,
        ];
    }

    private function extractInteractionsText(mixed $payload): string
    {
        if (! is_array($payload)) {
            return '';
        }

        $steps = $payload['steps'] ?? [];
        if (is_array($steps)) {
            for ($i = count($steps) - 1; $i >= 0; $i--) {
                $step = $steps[$i];
                if (! is_array($step)) {
                    continue;
                }

                if (($step['type'] ?? null) === 'model_output' && is_array($step['content'] ?? null)) {
                    $texts = [];
                    foreach ($step['content'] as $part) {
                        if (is_array($part) && ! empty($part['text']) && is_string($part['text'])) {
                            $texts[] = $part['text'];
                        }
                    }
                    if (! empty($texts)) {
                        return implode("\n", $texts);
                    }
                }
            }
        }

        $outputs = $payload['outputs'] ?? [];
        if (is_array($outputs)) {
            for ($i = count($outputs) - 1; $i >= 0; $i--) {
                $item = $outputs[$i];
                if (! is_array($item)) {
                    continue;
                }
                if (! empty($item['text']) && is_string($item['text'])) {
                    return $item['text'];
                }
                if (! empty($item['content']) && is_string($item['content'])) {
                    return $item['content'];
                }
                if (! empty($item['parts'][0]['text']) && is_string($item['parts'][0]['text'])) {
                    return $item['parts'][0]['text'];
                }
            }
        }

        if (! empty($payload['output']['text']) && is_string($payload['output']['text'])) {
            return $payload['output']['text'];
        }

        return '';
    }

    private function requestJsonFromOllama(string $prompt): ?array
    {
        $ollamaUrl = rtrim((string) config('services.ollama.url', 'http://127.0.0.1:11434'), '/');
        $ollamaModel = (string) config('services.ollama.model', 'qwen2.5:3b');

        try {
            $response = Http::connectTimeout(3)
                ->timeout(35)
                ->withOptions(['force_ip_resolve' => 'v4'])
                ->post("{$ollamaUrl}/api/chat", [
                    'model' => $ollamaModel,
                    'format' => 'json',
                    'stream' => false,
                    'options' => [
                        'temperature' => 0.3,
                        'num_predict' => 450,
                    ],
                    'messages' => [
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);

            if (! $response->successful()) {
                return null;
            }

            $rawText = (string) $response->json('message.content', '');
            return $this->decodeJsonObject($rawText);
        } catch (Throwable) {
            return null;
        }
    }

    private function decodeJsonObject(string $rawText): ?array
    {
        $cleaned = trim(preg_replace('/^```(?:json)?|```$/m', '', $rawText));
        $decoded = json_decode($cleaned, true);

        if (is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\{.*\}/s', $cleaned, $match)) {
            $decoded = json_decode($match[0], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return null;
    }
}