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
        $model = config('services.gemini.model', 'gemini-2.5-flash');
        $baseUrl = config('services.gemini.base_url');

        if (! $apiKey) {
            throw new RuntimeException('GEMINI_API_KEY is not configured in .env.');
        }

        $response = Http::timeout(30)
            ->post("{$baseUrl}/models/{$model}:generateContent?key={$apiKey}", [
                'contents' => [
                    ['parts' => $parts],
                ],
                'generationConfig' => [
                    'temperature' => 0.3,
                    'responseMimeType' => 'application/json',
                ],
            ]);

        if ($response->failed()) {
            $error = $response->json('error.message') ?? 'Gemini API request failed.';
            throw new RuntimeException($error, $response->status());
        }

        $rawText = (string) $response->json('candidates.0.content.parts.0.text', '');
        $cleaned = trim(preg_replace('/^```(?:json)?|```$/m', '', $rawText));
        $decoded = json_decode($cleaned, true);

        if (! is_array($decoded)) {
            throw new RuntimeException('Failed to parse structured JSON from Gemini.');
        }

        return $decoded;
    }
}