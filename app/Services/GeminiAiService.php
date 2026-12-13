<?php

namespace App\Services;

use App\Models\Patient;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiAiService
{
    public function analyzeMeal(
        Patient $patient,
        string $mealType,
        ?string $foodText = null,
        ?string $imageBase64 = null,
        ?string $mimeType = null,
        string $language = 'ar'
    ): array {
        $isKid = $patient->ui_mode === 'kids';
        $tone = $isKid
            ? 'warm, playful, encouraging, very simple words suitable for a child (max 2 short sentences)'
            : 'clear, supportive, practical clinical nutrition advice (max 3 sentences)';

        $langName = $language === 'en' ? 'English' : 'Arabic (simple Jordanian/modern standard)';

        $prompt = implode("\n", [
            'You are a nutrition assistant inside a diabetes and weight management app called Tawazun.',
            "Analyze the provided {$mealType} meal.",
            'Patient profile:',
            '- Mode: ' . $patient->ui_mode,
            '- Health condition: ' . ($patient->health_condition ?? 'general'),
            '- Diabetes type: ' . ($patient->diabetes_type ?? 'none'),
            '- Daily calorie goal: ' . ($patient->daily_calorie_goal ?? 'not set'),
            '- Daily carb goal (g): ' . ($patient->daily_carb_goal ?? 'not set'),
            $foodText ? "- Meal description: {$foodText}" : '- Meal description: Analyze from the attached image.',
            "Write ai_advice in {$langName} using a {$tone} tone. Never prescribe or change insulin doses.",
            'Return ONLY valid JSON matching this exact schema:',
            '{"food_name": "string", "calories": 0, "carbs_grams": 0.0, "sugar_grams": 0.0, "glycemic_index": 50, "safety_badge": "green|yellow|red", "ai_advice": "string"}',
        ]);

        $parts = [['text' => $prompt]];

        if ($imageBase64 && $mimeType) {
            $parts[] = [
                'inline_data' => [
                    'mime_type' => $mimeType,
                    'data' => $imageBase64,
                ],
            ];
        }

        return $this->requestJson($parts);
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

        return $this->requestJson([['text' => $prompt]]);
    }

    public function generateGuardianWeeklySummary(Patient $patient, array $stats, string $language = 'ar'): array
    {
        $langName = $language === 'en' ? 'English' : 'Arabic (warm and easy for parents)';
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

        return $this->requestJson([['text' => $prompt]]);
    }


    private function requestJson(array $parts): array
    {
        $apiKey = config('services.gemini.key');
        $primaryModel = config('services.gemini.model', 'gemini-3.8-flash');
        $baseUrl = rtrim((string) config('services.gemini.base_url', 'https://generativelanguage.googleapis.com/v1beta'), '/');

        if (! $apiKey) {
            throw new RuntimeException('GEMINI_API_KEY is not configured in .env.');
        }

        $models = array_values(array_unique(array_filter([
            'gemini-3.8-flash',
            $primaryModel,
            'gemini-2.5-flash',
            'gemini-2.5-flash-lite',
            'gemini-flash-latest',
        ])));

        $lastError = 'Gemini request failed.';
        $lastStatus = 503;

        foreach ($models as $model) {
            $response = Http::withoutVerifying()
                ->timeout(30)
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'X-goog-api-key' => $apiKey,
                ])
                ->post("{$baseUrl}/models/{$model}:generateContent", [
                    'contents' => [
                        ['parts' => $parts],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'responseMimeType' => 'application/json',
                    ],
                ]);

            if ($response->failed()) {
                $lastStatus = $response->status();
                $lastError = $response->json('error.message') ?? ('Gemini HTTP ' . $lastStatus);

                if (in_array($lastStatus, [400, 404, 410, 429, 500, 503], true)) {
                    continue;
                }

                throw new RuntimeException($lastError, $lastStatus);
            }

            $rawText = (string) $response->json('candidates.0.content.parts.0.text', '');
            $cleaned = trim(preg_replace('/^```(?:json)?|```$/m', '', $rawText));
            $decoded = json_decode($cleaned, true);

            if (is_array($decoded)) {
                return $decoded;
            }

            $lastError = 'Failed to parse structured JSON from Gemini.';
        }

        throw new RuntimeException($lastError, $lastStatus);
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

        return $this->requestJson([['text' => $prompt]]);
    }
}
