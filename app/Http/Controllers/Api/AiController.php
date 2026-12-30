<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MealLog;
use App\Models\Patient;
use App\Models\User;
use App\Services\GamificationService;
use App\Services\GeminiAiService;
use App\Services\SubscriptionGateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

class AiController extends Controller
{
    public function __construct(
        private GeminiAiService $ai,
        private SubscriptionGateService $gate,
        private GamificationService $gamification
    ) {}


    public function analyzeMeal(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'patient_id' => [$user->primary_role === 'guardian' ? 'required' : 'nullable', 'integer', 'exists:patients,id'],
            'meal_type' => ['required', 'in:breakfast,lunch,dinner,snack'],
            'food_text' => ['required_without:image', 'nullable', 'string', 'max:500'],
            'image' => ['required_without:food_text', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'language' => ['nullable', 'in:ar,en'],
            'auto_save' => ['nullable', 'boolean'],
        ]);

        if ($user->primary_role === 'guardian') {
            $patient = Patient::where('id', $validated['patient_id'])
                ->where('guardian_id', $user->id)
                ->first();

            if (! $patient) {
                return response()->json(['message' => 'Forbidden.'], 403);
            }
            $billingUser = $user;
        } else {
            $patient = $user->patient;
            if (! $patient) {
                return response()->json(['message' => 'Patient profile not found.'], 404);
            }
            $billingUser = $patient->guardian_id ? User::find($patient->guardian_id) : $user;
        }

        $dailyLimit = $billingUser
            ? $this->gate->getLimit($billingUser, 'max_daily_ai_meals', 3)
            : 3;

        $usedToday = $patient->mealLogs()
            ->whereDate('logged_date', now()->toDateString())
            ->whereNotNull('ai_advice')
            ->count();

        if ($dailyLimit !== null && $usedToday >= $dailyLimit) {
            return response()->json([
                'message' => "Daily AI meal analysis limit reached ({$dailyLimit}/day). Upgrade your plan for more.",
                'used_today' => $usedToday,
                'daily_limit' => $dailyLimit,
            ], 403);
        }

        $imageBase64 = null;
        $mimeType = null;
        $storedPath = null;
        $storedImageUrl = null;
        $inputSource = 'text';

        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $mimeType = $file->getMimeType();
            $imageBase64 = base64_encode(file_get_contents($file->getRealPath()));
            $storedPath = $file->store('meals', 'public');
            $storedImageUrl = asset('storage/' . $storedPath);
            $inputSource = 'image';
        }

        try {
            $analysis = $this->ai->analyzeMeal(
                $patient,
                $validated['meal_type'],
                $validated['food_text'] ?? null,
                $imageBase64,
                $mimeType,
                $validated['language'] ?? 'ar'
            );
        } catch (Throwable $e) {
            if ($storedPath) {
                Storage::disk('public')->delete($storedPath);
            }

            return response()->json([
                'message' => 'AI meal analysis is temporarily unavailable.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 502);
        }

        // Reject non-food / nonsensical inputs immediately
        $isFood = array_key_exists('is_food', $analysis)
            ? filter_var($analysis['is_food'], FILTER_VALIDATE_BOOLEAN)
            : true;

        if (! $isFood || trim((string) ($analysis['food_name'] ?? '')) === '') {
            if ($storedPath) {
                Storage::disk('public')->delete($storedPath);
            }

            return response()->json([
                'is_food' => false,
                'message' => ! empty($analysis['ai_advice'])
                    ? $analysis['ai_advice']
                    : 'Please enter a valid meal or upload a real food photo.',
            ], 422);
        }

        $mealLog = null;
        $xp = null;
        $autoSave = $request->has('auto_save')
            ? $request->boolean('auto_save')
            : false;

        if ($autoSave) {
            $mealLog = MealLog::create([
                'patient_id' => $patient->id,
                'meal_type' => $validated['meal_type'],
                'food_name' => $analysis['food_name'] ?? ($validated['food_text'] ?? 'Analyzed Meal'),
                'calories' => max(0, (int) ($analysis['calories'] ?? 0)),
                'carbs_grams' => max(0, round((float) ($analysis['carbs_grams'] ?? 0), 1)),
                'sugar_grams' => max(0, round((float) ($analysis['sugar_grams'] ?? 0), 1)),
                'glycemic_index' => isset($analysis['glycemic_index']) ? (int) $analysis['glycemic_index'] : null,
                'input_source' => $inputSource,
                'image_url' => $storedImageUrl,
                'ai_advice' => $analysis['ai_advice'] ?? null,
                'logged_date' => now()->toDateString(),
                'logged_time' => now()->format('H:i'),
            ]);

            $xp = $this->gamification->awardImmediate(
                $patient,
                'meal_log',
                GamificationService::XP_REWARDS['meal_log'],
                $mealLog->id,
                'AI analyzed meal: ' . $mealLog->food_name
            );
        }

        return response()->json([
            'message' => $autoSave ? 'Meal analyzed and logged.' : 'Meal analyzed. Confirm to log it.',
            'is_food' => true,
            'analysis' => $analysis,
            'meal_meta' => [
                'meal_type' => $validated['meal_type'],
                'input_source' => $inputSource,
                'image_url' => $storedImageUrl,
            ],
            'meal_log' => $mealLog,
            'gamification' => $xp,
            'quota' => [
                'used_today' => $autoSave ? $usedToday + 1 : $usedToday,
                'daily_limit' => $dailyLimit,
            ],
        ], $autoSave ? 201 : 200);
    }

    public function confirmMeal(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'patient_id' => [$user->primary_role === 'guardian' ? 'required' : 'nullable', 'integer', 'exists:patients,id'],
            'meal_type' => ['required', 'in:breakfast,lunch,dinner,snack'],
            'food_name' => ['required', 'string', 'max:255'],
            'calories' => ['required', 'numeric', 'min:0'],
            'carbs_grams' => ['required', 'numeric', 'min:0'],
            'sugar_grams' => ['nullable', 'numeric', 'min:0'],
            'glycemic_index' => ['nullable', 'integer', 'min:0', 'max:150'],
            'input_source' => ['nullable', 'in:text,image'],
            'image_url' => ['nullable', 'string', 'max:1000'],
            'ai_advice' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($user->primary_role === 'guardian') {
            $patient = Patient::where('id', $validated['patient_id'])
                ->where('guardian_id', $user->id)
                ->first();

            if (! $patient) {
                return response()->json(['message' => 'Forbidden.'], 403);
            }
        } else {
            $patient = $user->patient;
            if (! $patient) {
                return response()->json(['message' => 'Patient profile not found.'], 404);
            }
        }

        $needsParentApproval = $user->primary_role !== 'guardian'
            && $patient->ui_mode === 'kids'
            && ! empty($patient->guardian_id);

        $mealLog = MealLog::create([
            'patient_id' => $patient->id,
            'meal_type' => $validated['meal_type'],
            'food_name' => $validated['food_name'],
            'calories' => max(0, (int) round((float) $validated['calories'])),
            'carbs_grams' => max(0, round((float) $validated['carbs_grams'], 1)),
            'sugar_grams' => max(0, round((float) ($validated['sugar_grams'] ?? 0), 1)),
            'glycemic_index' => isset($validated['glycemic_index']) ? (int) $validated['glycemic_index'] : null,
            'input_source' => $validated['input_source'] ?? 'text',
            'image_url' => $validated['image_url'] ?? null,
            'ai_advice' => $validated['ai_advice'] ?? null,
            'verification_status' => $needsParentApproval ? 'pending' : 'approved',
            'verified_by' => $user->primary_role === 'guardian' ? $user->id : null,
            'verified_at' => $user->primary_role === 'guardian' ? now() : null,
            'logged_date' => now()->toDateString(),
            'logged_time' => now()->format('H:i'),
        ]);

        $xp = null;
        if (! $needsParentApproval) {
            $xp = $this->gamification->awardImmediate(
                $patient,
                'meal_log',
                GamificationService::XP_REWARDS['meal_log'],
                $mealLog->id,
                'AI analyzed meal: ' . $mealLog->food_name
            );
        }

        return response()->json([
            'message' => $needsParentApproval
                ? 'Meal logged! Waiting for parent confirmation to unlock your XP.'
                : 'Meal logged successfully.',
            'verification_status' => $mealLog->verification_status,
            'meal_log' => $mealLog,
            'gamification' => $xp,
        ], 201);
    }

    public function doctorPatientBrief(Request $request, Patient $patient): JsonResponse
    {
        $user = $request->user();
        $doctor = $user->doctor;

        if (! $this->gate->hasFeature($user, 'ai_brief')) {
            return response()->json([
                'message' => 'AI Patient Brief requires an upgraded Clinic plan.',
                'feature' => 'ai_brief',
            ], 403);
        }

        $isLinked = $patient->doctorLinks()
            ->where('doctor_id', $doctor->id)
            ->where('status', 'active')
            ->exists();

        if (! $isLinked) {
            return response()->json(['message' => 'Forbidden. Patient is not under your active care.'], 403);
        }

        $stats = $this->collectPatientStats($patient, 14);
        $language = $request->query('language', 'en');

        try {
            $brief = $this->ai->generateDoctorBrief($patient, $stats, $language);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Failed to generate AI clinical brief.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 502);
        }

        return response()->json([
            'patient_id' => $patient->id,
            'period_days' => 14,
            'metrics' => $stats,
            'brief' => $brief,
        ]);
    }

    public function generateHeroAvatar(Request $request): JsonResponse
    {
        $user = $request->user();
        $patient = $user?->patient;

        if (! $patient || $patient->ui_mode !== 'kids') {
            return response()->json(['message' => 'Avatar studio is available for kids mode accounts only.'], 403);
        }

        $validated = $request->validate([
            'gender' => ['nullable', 'in:boy,girl'],
            'hair_color' => ['nullable', 'string', 'max:40'],
            'eye_color' => ['nullable', 'string', 'max:40'],
            'outfit' => ['nullable', 'string', 'max:60'],
            'custom_prompt' => ['nullable', 'string', 'max:300'],
        ]);

        $profile = $this->gamification->getOrCreateProfile($patient);
        $step = 500;
        $totalXp = (int) $profile->total_xp;
        $earned = (int) floor($totalXp / $step);
        $used = (int) ($profile->ai_avatar_uses ?? 0);
        $remaining = max(0, $earned - $used);
        $nextMilestoneXp = ($earned + 1) * $step;
        $xpNeeded = max(0, $nextMilestoneXp - $totalXp);

        if ($remaining <= 0) {
            return response()->json([
                'message' => "Earn {$xpNeeded} more XP (reach {$nextMilestoneXp} XP) to unlock your next AI Hero Design token!",
                'locked' => true,
                'ai_avatar_quota' => [
                    'xp_step' => $step,
                    'total_xp' => $totalXp,
                    'earned' => $earned,
                    'used' => $used,
                    'remaining' => 0,
                    'can_generate' => false,
                    'next_milestone_xp' => $nextMilestoneXp,
                    'xp_needed' => $xpNeeded,
                ],
            ], 403);
        }

        $customPrompt = trim((string) ($validated['custom_prompt'] ?? ''));
        $primary = config('services.ai.avatar_provider', 'ollama');
        $order = $primary === 'gemini' ? ['gemini', 'ollama'] : ['ollama', 'gemini'];

        $dna = null;
        $provider = 'smart_local';

        foreach ($order as $candidate) {
            if ($candidate === 'ollama') {
                $dna = $this->requestAvatarFromOllama($user->name, $customPrompt, $validated);
            } elseif ($candidate === 'gemini') {
                $dna = $this->requestAvatarFromGemini($user->name, $customPrompt, $validated);
            }

            if (is_array($dna)) {
                $provider = $candidate;
                break;
            }
        }

        if (! is_array($dna)) {
            $dna = $this->buildSmartLocalRpgDna($user->name, $customPrompt, $validated);
        }

        $clean = $this->sanitizeRpgDna($dna, $user->name, $customPrompt, $validated);

        $profile->increment('ai_avatar_uses');
        $newUsed = $used + 1;
        $newRemaining = max(0, $earned - $newUsed);

        return response()->json([
            'provider' => $provider,
            'hero_title' => $clean['hero_title'],
            'rpg_dna' => [
                'skin_hex' => $clean['skin_hex'],
                'hair_hex' => $clean['hair_hex'],
                'hair_style' => $clean['hair_style'],
                'eye_hex' => $clean['eye_hex'],
                'suit_hex' => $clean['suit_hex'],
                'cape_hex' => $clean['cape_hex'],
                'accent_hex' => $clean['accent_hex'],
                'headgear' => $clean['headgear'],
                'accessory' => $clean['accessory'],
            ],
            'ai_avatar_prompt' => $customPrompt !== '' ? $customPrompt : json_encode($validated),
            'ai_avatar_quota' => [
                'xp_step' => $step,
                'total_xp' => $totalXp,
                'earned' => $earned,
                'used' => $newUsed,
                'remaining' => $newRemaining,
                'can_generate' => $newRemaining > 0,
                'next_milestone_xp' => $nextMilestoneXp,
                'xp_needed' => $xpNeeded,
            ],
        ]);
    }

    private function requestAvatarFromOllama(string $heroName, string $customPrompt, array $validated): ?array
    {
        $ollamaUrl = rtrim((string) config('services.ollama.url', 'http://127.0.0.1:11434'), '/');
        $ollamaModel = (string) config('services.ollama.model', 'qwen2.5:3b');

        $gender = $validated['gender'] ?? 'boy';
        $hairColor = $validated['hair_color'] ?? 'black';
        $eyeColor = $validated['eye_color'] ?? 'blue';
        $outfit = $validated['outfit'] ?? 'superhero';

        $userRequest = $customPrompt !== ''
            ? "Hero name: {$heroName}. Description: {$customPrompt}"
            : "Hero name: {$heroName}. Options: gender={$gender}, hair={$hairColor}, eyes={$eyeColor}, outfit={$outfit}";

        $systemPrompt = implode("\n", [
            'You are a creative 2D RPG character designer for a kids game.',
            'Design colors, hairstyle, headgear, and accessory that strictly match the requested description.',
            'Output ONLY a single JSON object with keys: hero_title, skin_hex, hair_hex, hair_style, eye_hex, suit_hex, cape_hex, accent_hex, headgear, accessory.',
            'All *_hex fields MUST be valid 6-digit hex colors like #dc2626.',
            'hair_style MUST be one of: short, spiky, long, bob, twin_tails.',
            'headgear MUST be one of: none, wizard_hat, crown, helmet, headband, hood, cat_ears, visor.',
            'accessory MUST be one of: none, wand, shield, sword, bow, star_staff, cape_wings.',
            'Never copy colors from examples unless the user asks for that color.',
        ]);

        try {
            $response = Http::connectTimeout(2)
                ->timeout(30)
                ->post("{$ollamaUrl}/api/chat", [
                    'model' => $ollamaModel,
                    'format' => 'json',
                    'stream' => false,
                    'options' => [
                        'temperature' => 0.7,
                        'num_predict' => 220,
                    ],
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => 'Hero name: Ali. Description: green forest archer'],
                        ['role' => 'assistant', 'content' => '{"hero_title":"Forest Archer Ali","skin_hex":"#fed7aa","hair_hex":"#78350f","hair_style":"spiky","eye_hex":"#16a34a","suit_hex":"#15803d","cape_hex":"#166534","accent_hex":"#bef264","headgear":"hood","accessory":"bow"}'],
                        ['role' => 'user', 'content' => 'Hero name: Sara. Description: ice cat princess'],
                        ['role' => 'assistant', 'content' => '{"hero_title":"Ice Cat Princess","skin_hex":"#ffedd5","hair_hex":"#e0f2fe","hair_style":"twin_tails","eye_hex":"#0ea5e9","suit_hex":"#38bdf8","cape_hex":"#bae6fd","accent_hex":"#ffffff","headgear":"cat_ears","accessory":"star_staff"}'],
                        ['role' => 'user', 'content' => $userRequest],
                    ],
                ]);

            if (! $response->successful()) {
                return null;
            }

            $rawText = (string) $response->json('message.content', '');
            if (preg_match('/\{.*\}/s', $rawText, $match)) {
                $decoded = json_decode($match[0], true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        } catch (Throwable) {
        }

        return null;
    }

    private function sanitizeRpgDna(array $dna, string $heroName, string $customPrompt, array $defaults): array
    {
        $fallback = $this->buildSmartLocalRpgDna($heroName, $customPrompt, $defaults);

        $hex = static function ($value, string $default): string {
            $v = trim((string) $value);
            return preg_match('/^#[0-9a-fA-F]{6}$/', $v) ? $v : $default;
        };

        $allowedHair = ['short', 'spiky', 'long', 'bob', 'twin_tails'];
        $allowedHeadgear = ['none', 'wizard_hat', 'crown', 'helmet', 'headband', 'hood', 'cat_ears', 'visor'];
        $allowedAccessory = ['none', 'wand', 'shield', 'sword', 'bow', 'star_staff', 'cape_wings'];

        $hairStyle = strtolower(trim((string) ($dna['hair_style'] ?? '')));
        if (! in_array($hairStyle, $allowedHair, true)) {
            $hairStyle = $fallback['hair_style'];
        }

        $headgear = strtolower(trim((string) ($dna['headgear'] ?? '')));
        if (! in_array($headgear, $allowedHeadgear, true)) {
            $headgear = match (true) {
                str_contains($headgear, 'band') => 'headband',
                str_contains($headgear, 'hat') => 'wizard_hat',
                str_contains($headgear, 'crown') || str_contains($headgear, 'tiara') => 'crown',
                str_contains($headgear, 'helm') => 'helmet',
                str_contains($headgear, 'hood') || str_contains($headgear, 'cowl') => 'hood',
                str_contains($headgear, 'cat') || str_contains($headgear, 'ear') => 'cat_ears',
                str_contains($headgear, 'visor') || str_contains($headgear, 'mask') => 'visor',
                default => $fallback['headgear'],
            };
        }

        $accessory = strtolower(trim((string) ($dna['accessory'] ?? '')));
        if (! in_array($accessory, $allowedAccessory, true)) {
            $accessory = match (true) {
                str_contains($accessory, 'sword') || str_contains($accessory, 'katana') || str_contains($accessory, 'blade') => 'sword',
                str_contains($accessory, 'shield') => 'shield',
                str_contains($accessory, 'bow') => 'bow',
                str_contains($accessory, 'wand') => 'wand',
                str_contains($accessory, 'staff') => 'star_staff',
                str_contains($accessory, 'wing') => 'cape_wings',
                default => $fallback['accessory'],
            };
        }

        return [
            'hero_title' => trim((string) ($dna['hero_title'] ?? '')) ?: $fallback['hero_title'],
            'skin_hex' => $hex($dna['skin_hex'] ?? '', $fallback['skin_hex']),
            'hair_hex' => $hex($dna['hair_hex'] ?? '', $fallback['hair_hex']),
            'hair_style' => $hairStyle,
            'eye_hex' => $hex($dna['eye_hex'] ?? '', $fallback['eye_hex']),
            'suit_hex' => $hex($dna['suit_hex'] ?? '', $fallback['suit_hex']),
            'cape_hex' => $hex($dna['cape_hex'] ?? '', $fallback['cape_hex']),
            'accent_hex' => $hex($dna['accent_hex'] ?? '', $fallback['accent_hex']),
            'headgear' => $headgear,
            'accessory' => $accessory,
        ];
    }

    private function requestAvatarFromGemini(string $heroName, string $customPrompt, array $validated): ?array
    {
        if (! config('services.gemini.key')) {
            return null;
        }

        try {
            $dna = $this->ai->designHeroAvatar(
                $heroName,
                $customPrompt !== '' ? $customPrompt : null,
                $validated
            );

            return is_array($dna) ? $dna : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function buildSmartLocalRpgDna(string $heroName, string $prompt, array $defaults): array
    {
        $text = strtolower($prompt);
        $isGirl = str_contains($text, 'girl')
            || str_contains($text, 'princess')
            || str_contains($text, 'queen')
            || str_contains($text, 'woman')
            || (($defaults['gender'] ?? 'boy') === 'girl' && ! str_contains($text, 'boy') && ! str_contains($text, 'man'));

        $dna = [
            'hero_title' => $prompt !== '' ? ucwords(substr($prompt, 0, 24)) : ('Super ' . $heroName),
            'skin_hex' => '#fed7aa',
            'hair_hex' => '#1e293b',
            'hair_style' => $isGirl ? 'long' : 'spiky',
            'eye_hex' => '#0284c7',
            'suit_hex' => $isGirl ? '#ec4899' : '#2563eb',
            'cape_hex' => $isGirl ? '#a855f7' : '#ef4444',
            'accent_hex' => '#facc15',
            'headgear' => 'none',
            'accessory' => 'none',
        ];

        if (str_contains($text, 'batman') || str_contains($text, 'bat')) {
            $dna['suit_hex'] = '#1f2937';
            $dna['cape_hex'] = '#0f172a';
            $dna['accent_hex'] = '#facc15';
            $dna['headgear'] = 'cat_ears';
            $dna['accessory'] = 'cape_wings';
        } elseif (str_contains($text, 'spider')) {
            $dna['suit_hex'] = '#dc2626';
            $dna['cape_hex'] = '#1d4ed8';
            $dna['accent_hex'] = '#ffffff';
            $dna['headgear'] = 'visor';
        } elseif (str_contains($text, 'iron')) {
            $dna['suit_hex'] = '#b91c1c';
            $dna['cape_hex'] = '#f59e0b';
            $dna['accent_hex'] = '#38bdf8';
            $dna['headgear'] = 'helmet';
        } elseif (str_contains($text, 'cat') || str_contains($text, 'kitty') || str_contains($text, 'neko')) {
            $dna['hair_hex'] = '#f97316';
            $dna['suit_hex'] = '#fb923c';
            $dna['cape_hex'] = '#fef08a';
            $dna['eye_hex'] = '#16a34a';
            $dna['headgear'] = 'cat_ears';
        } elseif (str_contains($text, 'ninja') || str_contains($text, 'shadow')) {
            $dna['suit_hex'] = '#0f172a';
            $dna['cape_hex'] = '#dc2626';
            $dna['headgear'] = 'headband';
            $dna['accessory'] = 'sword';
        } elseif (str_contains($text, 'princess') || str_contains($text, 'queen') || str_contains($text, 'king')) {
            $dna['hair_style'] = $isGirl ? 'twin_tails' : 'short';
            $dna['suit_hex'] = '#db2777';
            $dna['cape_hex'] = '#f472b6';
            $dna['headgear'] = 'crown';
            $dna['accessory'] = 'star_staff';
        } elseif (str_contains($text, 'wizard') || str_contains($text, 'mage') || str_contains($text, 'magic')) {
            $dna['suit_hex'] = '#6d28d9';
            $dna['cape_hex'] = '#4c1d95';
            $dna['headgear'] = 'wizard_hat';
            $dna['accessory'] = 'wand';
        } elseif (str_contains($text, 'knight') || str_contains($text, 'warrior')) {
            $dna['suit_hex'] = '#64748b';
            $dna['cape_hex'] = '#b91c1c';
            $dna['headgear'] = 'helmet';
            $dna['accessory'] = 'shield';
        } elseif (str_contains($text, 'robot') || str_contains($text, 'cyber') || str_contains($text, 'space')) {
            $dna['suit_hex'] = '#0ea5e9';
            $dna['cape_hex'] = '#1e293b';
            $dna['accent_hex'] = '#22d3ee';
            $dna['headgear'] = 'visor';
        }

        if (str_contains($text, 'ice') || str_contains($text, 'snow') || str_contains($text, 'blue')) {
            $dna['suit_hex'] = '#0284c7';
            $dna['cape_hex'] = '#7dd3fc';
            $dna['accent_hex'] = '#e0f2fe';
        } elseif (str_contains($text, 'fire') || str_contains($text, 'red')) {
            $dna['suit_hex'] = '#dc2626';
            $dna['cape_hex'] = '#f97316';
            $dna['accent_hex'] = '#fde047';
        } elseif (str_contains($text, 'green') || str_contains($text, 'forest')) {
            $dna['suit_hex'] = '#16a34a';
            $dna['cape_hex'] = '#15803d';
            $dna['accent_hex'] = '#bef264';
        } elseif (str_contains($text, 'pink') || str_contains($text, 'purple')) {
            $dna['suit_hex'] = '#a855f7';
            $dna['cape_hex'] = '#ec4899';
        } elseif (str_contains($text, 'gold') || str_contains($text, 'yellow')) {
            $dna['suit_hex'] = '#eab308';
            $dna['cape_hex'] = '#ca8a04';
        }

        if (str_contains($text, 'sword')) {
            $dna['accessory'] = 'sword';
        } elseif (str_contains($text, 'shield')) {
            $dna['accessory'] = 'shield';
        } elseif (str_contains($text, 'bow') || str_contains($text, 'archer') || str_contains($text, 'sniper')) {
            $dna['accessory'] = 'bow';
        } elseif (str_contains($text, 'wand')) {
            $dna['accessory'] = 'wand';
        } elseif (str_contains($text, 'wing')) {
            $dna['accessory'] = 'cape_wings';
        }

        if (str_contains($text, 'crown')) {
            $dna['headgear'] = 'crown';
        } elseif (str_contains($text, 'hood')) {
            $dna['headgear'] = 'hood';
        } elseif (str_contains($text, 'helmet')) {
            $dna['headgear'] = 'helmet';
        } elseif (str_contains($text, 'hat')) {
            $dna['headgear'] = 'wizard_hat';
        }

        if (str_contains($text, 'blonde') || str_contains($text, 'yellow hair')) {
            $dna['hair_hex'] = '#facc15';
        } elseif (str_contains($text, 'white hair') || str_contains($text, 'silver')) {
            $dna['hair_hex'] = '#e2e8f0';
        } elseif (str_contains($text, 'red hair') || str_contains($text, 'ginger')) {
            $dna['hair_hex'] = '#ea580c';
        }

        return $dna;
    }


    public function guardianDailySummary(Request $request, Patient $patient): JsonResponse
    {
        $user = $request->user();

        if ((int) $patient->guardian_id !== (int) $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if (! $this->hasFamilyCareAccess($user)) {
            return response()->json([
                'message' => 'End-of-Day AI Summary & Smart Alerts require an active Family Care subscription.',
                'upgrade_required' => true,
                'feature' => 'daily_ai_summary',
            ], 403);
        }

        $validated = $request->validate([
            'date' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $date = $validated['date'] ?? now()->toDateString();

        $patient->loadMissing('user:id,name');

        $snapshot = $this->collectDailySnapshot($patient, $date);
        $alerts = $this->buildDailyAlerts($patient, $snapshot);

        try {
            $report = $this->ai->generateGuardianDailySummary($patient, $snapshot, $alerts);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Failed to generate End-of-Day AI summary.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 502);
        }

        return response()->json([
            'patient_id' => $patient->id,
            'child_name' => $patient->user?->name ?? 'Child',
            'date' => $date,
            'metrics' => $snapshot['totals'],
            'alerts' => $alerts,
            'report' => $report,
        ]);
    }

    public function guardianWeeklySummary(Request $request, Patient $patient): JsonResponse
    {
        $user = $request->user();

        if ((int) $patient->guardian_id !== (int) $user->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if (! $this->hasFamilyCareAccess($user)) {
            return response()->json([
                'message' => 'Weekly AI Summary requires an active Family Care subscription.',
                'upgrade_required' => true,
                'feature' => 'weekly_summary',
            ], 403);
        }

        $stats = $this->collectPatientStats($patient, 7);

        try {
            $summary = $this->ai->generateGuardianWeeklySummary($patient, $stats, 'en');
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Failed to generate weekly AI summary.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 502);
        }

        return response()->json([
            'patient_id' => $patient->id,
            'period_days' => 7,
            'metrics' => $stats,
            'summary' => $summary,
        ]);
    }

    private function hasFamilyCareAccess(User $user): bool
    {
        if (
            $this->gate->hasFeature($user, 'daily_ai_summary')
            || $this->gate->hasFeature($user, 'weekly_summary')
            || $this->gate->hasFeature($user, 'ai_summary')
        ) {
            return true;
        }

        $active = $user->activeSubscription()->with('plan')->first();

        return $active !== null && (float) ($active->plan?->price ?? 0) > 0;
    }

    private function collectDailySnapshot(Patient $patient, string $date): array
    {
        $glucose = $patient->glucoseLogs()
            ->where('verification_status', '!=', 'rejected')
            ->whereDate('logged_date', $date)
            ->orderBy('logged_time')
            ->get();

        $meals = $patient->mealLogs()
            ->where('verification_status', '!=', 'rejected')
            ->whereDate('logged_date', $date)
            ->orderBy('logged_time')
            ->get();

        $insulin = $patient->insulinLogs()
            ->where('verification_status', '!=', 'rejected')
            ->whereDate('logged_date', $date)
            ->orderBy('logged_time')
            ->get();

        $pendingCount = $glucose->where('verification_status', 'pending')->count()
            + $meals->where('verification_status', 'pending')->count()
            + $insulin->where('verification_status', 'pending')->count();

        $xpEarnedToday = (int) $patient->xpTransactions()
            ->whereDate('created_at', $date)
            ->where('points', '>', 0)
            ->sum('points');

        $inRangeCount = $glucose->filter(fn($g) => $g->reading_value >= 70 && $g->reading_value <= 180)->count();

        return [
            'date' => $date,
            'totals' => [
                'glucose_count' => $glucose->count(),
                'glucose_avg' => $glucose->count() ? round((float) $glucose->avg('reading_value'), 1) : null,
                'glucose_min' => $glucose->count() ? (float) $glucose->min('reading_value') : null,
                'glucose_max' => $glucose->count() ? (float) $glucose->max('reading_value') : null,
                'in_range_count' => $inRangeCount,
                'hypo_count' => $glucose->where('reading_value', '<', 70)->count(),
                'elevated_count' => $glucose->filter(fn($g) => $g->reading_value > 180 && $g->reading_value <= 250)->count(),
                'hyper_count' => $glucose->where('reading_value', '>', 250)->count(),
                'meals_count' => $meals->count(),
                'total_calories' => (int) $meals->sum('calories'),
                'total_carbs' => round((float) $meals->sum('carbs_grams'), 1),
                'total_sugar' => round((float) $meals->sum('sugar_grams'), 1),
                'insulin_count' => $insulin->count(),
                'total_insulin_units' => round((float) $insulin->sum('units'), 1),
                'basal_logged' => $insulin->where('insulin_type', 'basal')->isNotEmpty(),
                'pending_verifications' => $pendingCount,
                'xp_earned_today' => $xpEarnedToday,
            ],
            'glucose_entries' => $glucose->map(fn($g) => [
                'value' => $g->reading_value,
                'when' => $g->measurement_time,
                'time' => substr((string) $g->logged_time, 0, 5),
                'status' => $g->verification_status,
            ])->values()->all(),
            'meal_entries' => $meals->map(fn($m) => [
                'meal_type' => $m->meal_type,
                'food_name' => $m->food_name,
                'calories' => $m->calories,
                'carbs_grams' => $m->carbs_grams,
                'sugar_grams' => $m->sugar_grams,
                'time' => substr((string) $m->logged_time, 0, 5),
            ])->values()->all(),
            'insulin_entries' => $insulin->map(fn($i) => [
                'type' => $i->insulin_type,
                'units' => $i->units,
                'time' => substr((string) $i->logged_time, 0, 5),
                'notes' => $i->notes,
            ])->values()->all(),
        ];
    }

    private function buildDailyAlerts(Patient $patient, array $snapshot): array
    {
        $t = $snapshot['totals'];
        $alerts = [];

        if ($t['hypo_count'] > 0) {
            $alerts[] = [
                'severity' => 'critical',
                'code' => 'hypoglycemia',
                'title' => 'Low Blood Sugar Alert (< 70 mg/dL)',
                'message' => "{$t['hypo_count']} low reading(s) logged today (lowest: {$t['glucose_min']} mg/dL). Monitor closely and check with your doctor if this repeats.",
            ];
        }

        if ($t['hyper_count'] > 0) {
            $alerts[] = [
                'severity' => 'critical',
                'code' => 'hyperglycemia',
                'title' => 'High Blood Sugar Alert (> 250 mg/dL)',
                'message' => "{$t['hyper_count']} critical high reading(s) logged today (highest: {$t['glucose_max']} mg/dL). Review meals and follow your doctor's action plan.",
            ];
        } elseif ($t['elevated_count'] > 0) {
            $alerts[] = [
                'severity' => 'warning',
                'code' => 'elevated_glucose',
                'title' => 'Elevated Glucose Readings',
                'message' => "{$t['elevated_count']} reading(s) were between 181 and 250 mg/dL today (average {$t['glucose_avg']} mg/dL).",
            ];
        }

        if ($t['glucose_count'] === 0) {
            $alerts[] = [
                'severity' => 'warning',
                'code' => 'missing_glucose',
                'title' => 'No Glucose Checks Logged Today',
                'message' => 'No blood glucose readings have been logged for this date yet.',
            ];
        }

        if (in_array($patient->insulin_regimen, ['basal_only', 'basal_bolus'], true) && ! $t['basal_logged']) {
            $alerts[] = [
                'severity' => 'warning',
                'code' => 'missing_basal',
                'title' => 'Basal Insulin Not Logged',
                'message' => 'This child’s active regimen includes daily basal insulin, and none is logged for this date yet.',
            ];
        }

        if ($patient->daily_carb_goal && $t['total_carbs'] > $patient->daily_carb_goal) {
            $over = round($t['total_carbs'] - $patient->daily_carb_goal, 1);
            $alerts[] = [
                'severity' => 'warning',
                'code' => 'carb_goal_exceeded',
                'title' => 'Daily Carb Goal Exceeded',
                'message' => "Total carbs reached {$t['total_carbs']}g, exceeding the {$patient->daily_carb_goal}g goal by {$over}g.",
            ];
        }

        if ($t['pending_verifications'] > 0) {
            $alerts[] = [
                'severity' => 'info',
                'code' => 'pending_verifications',
                'title' => 'Logs Waiting for Parent Verification',
                'message' => "{$t['pending_verifications']} log(s) entered by your child today are still waiting for your confirmation.",
            ];
        }

        if (empty($alerts) && $t['glucose_count'] > 0) {
            $alerts[] = [
                'severity' => 'positive',
                'code' => 'steady_day',
                'title' => 'Great, Balanced Day',
                'message' => "All {$t['glucose_count']} glucose readings stayed in range today with an average of {$t['glucose_avg']} mg/dL.",
            ];
        }

        return $alerts;
    }

    private function collectPatientStats(Patient $patient, int $days): array
    {
        $since = now()->subDays($days)->toDateString();

        $glucose = $patient->glucoseLogs()
            ->where('verification_status', '!=', 'rejected')
            ->where('logged_date', '>=', $since)
            ->get();

        $meals = $patient->mealLogs()
            ->where('verification_status', '!=', 'rejected')
            ->where('logged_date', '>=', $since)
            ->get();

        $insulin = $patient->insulinLogs()
            ->where('verification_status', '!=', 'rejected')
            ->where('logged_date', '>=', $since)
            ->get();

        return [
            'glucose_count' => $glucose->count(),
            'glucose_avg' => $glucose->count() ? round((float) $glucose->avg('reading_value'), 1) : null,
            'glucose_min' => $glucose->count() ? (float) $glucose->min('reading_value') : null,
            'glucose_max' => $glucose->count() ? (float) $glucose->max('reading_value') : null,
            'hypo_events_below_70' => $glucose->where('reading_value', '<', 70)->count(),
            'hyper_events_above_250' => $glucose->where('reading_value', '>', 250)->count(),
            'meals_count' => $meals->count(),
            'avg_meal_calories' => $meals->count() ? round((float) $meals->avg('calories'), 1) : null,
            'avg_meal_carbs' => $meals->count() ? round((float) $meals->avg('carbs_grams'), 1) : null,
            'insulin_doses_count' => $insulin->count(),
            'total_insulin_units' => round((float) $insulin->sum('units'), 1),
        ];
    }
}
