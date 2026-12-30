<?php

namespace App\Http\Controllers\Api\Patient;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\XpTransaction;
use App\Services\GamificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class KidsGamificationController extends Controller
{
    public const COMPANIONS = [
        [
            'key' => 'labib_bot',
            'name' => 'Labib Bot',
            'rarity' => 'Starter',
            'required_xp' => 0,
            'description' => 'Your loyal floating helper bot with a glowing golden halo.',
        ],
        [
            'key' => 'star_owl',
            'name' => 'Luna Owl',
            'rarity' => 'Common',
            'required_xp' => 300,
            'description' => 'A wise starlight owl that watches over your daily checks.',
        ],
        [
            'key' => 'emerald_fox',
            'name' => 'Spark Fox',
            'rarity' => 'Rare',
            'required_xp' => 750,
            'description' => 'A quick emerald spirit fox powered by healthy meal energy.',
        ],
        [
            'key' => 'crystal_wolf',
            'name' => 'Frost Wolf',
            'rarity' => 'Rare',
            'required_xp' => 1300,
            'description' => 'A brave crystal wolf guardian with an icy energy aura.',
        ],
        [
            'key' => 'sky_griffin',
            'name' => 'Aero Griffin',
            'rarity' => 'Epic',
            'required_xp' => 2000,
            'description' => 'A noble winged griffin that soars across the Hero Mansion.',
        ],
        [
            'key' => 'solar_phoenix',
            'name' => 'Solar Phoenix',
            'rarity' => 'Mythic',
            'required_xp' => 2750,
            'description' => 'A radiant firebird radiating golden warmth and strength.',
        ],
        [
            'key' => 'cosmic_dragon',
            'name' => 'Astra Dragon',
            'rarity' => 'Legendary',
            'required_xp' => 3500,
            'description' => 'The legendary starry dragon reserved for true Tawazun champions.',
        ],
    ];

    public const AI_AVATAR_XP_STEP = 500;



    public const ACADEMY_LESSONS = [
        [
            'key' => 'sugar_energy',
            'title' => 'What Is Blood Sugar?',
            'subtitle' => 'Learn how glucose powers your muscles and brain like superhero fuel.',
            'badge' => 'Fuel Master',
            'icon' => '⚡',
            'color' => '#4f46e5',
            'duration' => '1 min',
            'xp_reward' => 40,
            'video_url' => null,
            'slides' => [
                [
                    'emoji' => '🍎⚡',
                    'heading' => 'Food Turns Into Fuel',
                    'caption' => 'When you eat healthy carbs like fruit, rice, or bread, your body turns them into glucose — tiny energy sparks that travel in your blood.',
                ],
                [
                    'emoji' => '🧠🏃',
                    'heading' => 'Fuel for Brain & Muscles',
                    'caption' => 'Your brain needs glucose to think clearly at school, and your muscles use it to run, jump, and play.',
                ],
                [
                    'emoji' => '🎯🩸',
                    'heading' => 'Keeping the Balance',
                    'caption' => 'Just like a race car needs the right fuel level, checking blood sugar helps you stay in your safe green zone.',
                ],
            ],
            'questions' => [
                [
                    'question' => 'What is glucose mainly used for inside your body?',
                    'options' => [
                        'Giving energy to your brain and muscles',
                        'Making your hair grow faster',
                        'Turning your eyes blue',
                    ],
                    'correct_index' => 0,
                    'explanation' => 'Glucose is your body’s main energy fuel for thinking, moving, and playing.',
                ],
                [
                    'question' => 'Where does most of your body’s glucose come from?',
                    'options' => [
                        'Watching TV',
                        'Carbohydrate foods and drinks you eat',
                        'Sleeping in a dark room',
                    ],
                    'correct_index' => 1,
                    'explanation' => 'Foods with carbohydrates break down into glucose during digestion.',
                ],
                [
                    'question' => 'Why do heroes check their blood sugar regularly?',
                    'options' => [
                        'To keep their glucose balanced and safe',
                        'To skip eating meals',
                        'Only when they are bored',
                    ],
                    'correct_index' => 0,
                    'explanation' => 'Checking regularly lets you and your parents keep blood sugar in a healthy target range.',
                ],
            ],
        ],
        [
            'key' => 'insulin_key',
            'title' => 'Insulin: The Magic Key',
            'subtitle' => 'Discover how insulin unlocks your cells so sugar can turn into strength.',
            'badge' => 'Key Guardian',
            'icon' => '🔑',
            'color' => '#0891b2',
            'duration' => '1 min',
            'xp_reward' => 40,
            'video_url' => null,
            'slides' => [
                [
                    'emoji' => '🚪🔒',
                    'heading' => 'Cells Have Tiny Doors',
                    'caption' => 'Every cell in your body has a tiny door that keeps glucose outside until the right key opens it.',
                ],
                [
                    'emoji' => '🔑✨',
                    'heading' => 'Insulin Unlocks Energy',
                    'caption' => 'Insulin acts like a magic key. It opens the cell doors so glucose can enter and power you up!',
                ],
                [
                    'emoji' => '🩺⏰',
                    'heading' => 'Follow Your Doctor’s Plan',
                    'caption' => 'Taking the right insulin dose on time with your parent’s help keeps your energy steady all day.',
                ],
            ],
            'questions' => [
                [
                    'question' => 'What job does insulin do in your body?',
                    'options' => [
                        'It acts like a key that lets glucose enter your cells',
                        'It makes sugary candy healthier',
                        'It replaces drinking water',
                    ],
                    'correct_index' => 0,
                    'explanation' => 'Insulin unlocks your body’s cells so glucose can move from your blood into cells for energy.',
                ],
                [
                    'question' => 'Who decides how much insulin you should take?',
                    'options' => [
                        'Your doctor’s treatment plan and your parents',
                        'Random guesses',
                        'Your classmates at school',
                    ],
                    'correct_index' => 0,
                    'explanation' => 'Always follow your doctor’s plan and confirm doses with your parent or guardian.',
                ],
                [
                    'question' => 'What happens if there is not enough insulin to unlock the cells?',
                    'options' => [
                        'Glucose stays in the blood and blood sugar goes high',
                        'Blood sugar instantly disappears',
                        'You turn invisible',
                    ],
                    'correct_index' => 0,
                    'explanation' => 'Without enough insulin, glucose builds up in the bloodstream instead of fueling your cells.',
                ],
            ],
        ],
        [
            'key' => 'smart_plate',
            'title' => 'Building a Super Hero Plate',
            'subtitle' => 'Spot slow-energy healthy foods vs. fast-sugar spikes.',
            'badge' => 'Smart Chef',
            'icon' => '🥗',
            'color' => '#10b981',
            'duration' => '1 min',
            'xp_reward' => 50,
            'video_url' => null,
            'slides' => [
                [
                    'emoji' => '🥦🍗',
                    'heading' => 'Power Veggies & Protein',
                    'caption' => 'Eggs, chicken, yogurt, and crunchy veggies keep you full and strong without spiking your blood sugar.',
                ],
                [
                    'emoji' => '🍞🍎',
                    'heading' => 'Smart Balanced Carbs',
                    'caption' => 'Whole grains and fresh fruit give steady energy when paired with protein and measured portions.',
                ],
                [
                    'emoji' => '🥤🍩',
                    'heading' => 'Watch Out for Sugar Spikes',
                    'caption' => 'Soda and candy push blood sugar up very fast. Save treats for special times with your parent’s plan.',
                ],
            ],
            'questions' => [
                [
                    'question' => 'Which snack gives steady energy without a big sugar spike?',
                    'options' => [
                        'A can of regular soda and gummies',
                        'Apple slices with a handful of nuts or cheese',
                        'Three frosted donuts',
                    ],
                    'correct_index' => 1,
                    'explanation' => 'Pairing fiber-rich fruit with protein or healthy fats keeps blood sugar much steadier.',
                ],
                [
                    'question' => 'Why should you drink water instead of sugary juice most of the time?',
                    'options' => [
                        'Water hydrates you with zero sugar spikes',
                        'Water has more sugar than soda',
                        'Water is only for plants',
                    ],
                    'correct_index' => 0,
                    'explanation' => 'Plain water keeps your body hydrated and helps keep blood sugar in range.',
                ],
                [
                    'question' => 'Which plate is best for a Tawazun Hero lunch?',
                    'options' => [
                        'Only French fries and soda',
                        'Grilled chicken, colorful salad, and a measured scoop of rice',
                        'A giant bowl of candy',
                    ],
                    'correct_index' => 1,
                    'explanation' => 'Combining lean protein, veggies, and balanced carbs builds a strong, steady meal.',
                ],
            ],
        ],
        [
            'key' => 'low_sugar_rescue',
            'title' => 'Low Sugar Rescue Plan',
            'subtitle' => 'Know the warning signs of low blood sugar and how to act fast.',
            'badge' => 'Safety Hero',
            'icon' => '🛡️',
            'color' => '#f59e0b',
            'duration' => '1 min',
            'xp_reward' => 50,
            'video_url' => null,
            'slides' => [
                [
                    'emoji' => '😵‍💫💦',
                    'heading' => 'Listen to Body Signals',
                    'caption' => 'Feeling shaky, sweaty, dizzy, or suddenly super hungry can mean your blood sugar is below 70 mg/dL.',
                ],
                [
                    'emoji' => '🗣️👩‍👦',
                    'heading' => 'Tell an Adult Right Away',
                    'caption' => 'Stop playing immediately and tell your parent, teacher, or school nurse so they can check your sugar.',
                ],
                [
                    'emoji' => '🧃⏱️',
                    'heading' => 'Fast Carbs & 15-Minute Check',
                    'caption' => 'With an adult, take a fast-acting carb like small juice or glucose tabs, rest, and re-check in 15 minutes.',
                ],
            ],
            'questions' => [
                [
                    'question' => 'Which feeling can be a sign of low blood sugar?',
                    'options' => [
                        'Feeling shaky, sweaty, or dizzy',
                        'Feeling like your shoes are too colorful',
                        'Wanting to paint a picture',
                    ],
                    'correct_index' => 0,
                    'explanation' => 'Shakiness, sweating, dizziness, or sudden weakness are classic low-sugar warning signs.',
                ],
                [
                    'question' => 'What should you do first if you feel shaky at school?',
                    'options' => [
                        'Keep running faster',
                        'Stop playing and tell your teacher or parent right away',
                        'Hide quietly without telling anyone',
                    ],
                    'correct_index' => 1,
                    'explanation' => 'Always tell a trusted adult immediately so you can check your blood sugar safely.',
                ],
                [
                    'question' => 'After treating low blood sugar with an adult, what should you do next?',
                    'options' => [
                        'Rest and re-check blood sugar after 15 minutes',
                        'Never check blood sugar again',
                        'Run a marathon immediately',
                    ],
                    'correct_index' => 0,
                    'explanation' => 'Resting and re-checking in 15 minutes confirms your glucose is safely back in range.',
                ],
            ],
        ],
        [
            'key' => 'active_hero',
            'title' => 'Exercise & Safe Blood Sugar',
            'subtitle' => 'Move your body safely and learn when to rest or hydrate.',
            'badge' => 'Fitness Star',
            'icon' => '🏃',
            'color' => '#ec4899',
            'duration' => '1 min',
            'xp_reward' => 60,
            'video_url' => null,
            'slides' => [
                [
                    'emoji' => '💪✨',
                    'heading' => 'Movement Helps Insulin Work',
                    'caption' => 'Playing sports, walking, or doing AR workouts helps your muscles use glucose more smoothly.',
                ],
                [
                    'emoji' => '🩸✅',
                    'heading' => 'Check Before You Play',
                    'caption' => 'Check your blood sugar before active games. If it is too low (< 90) or very high (> 250), rest first and tell your parent.',
                ],
                [
                    'emoji' => '💧🎒',
                    'heading' => 'Pack Water & a Snack',
                    'caption' => 'Bring your water bottle and keep a quick rescue snack nearby whenever you head to sports or the park.',
                ],
            ],
            'questions' => [
                [
                    'question' => 'How does safe exercise help a hero with diabetes?',
                    'options' => [
                        'It helps muscles use glucose and keeps your heart strong',
                        'It stops your body from ever needing water',
                        'It replaces checking blood sugar',
                    ],
                    'correct_index' => 0,
                    'explanation' => 'Active play strengthens your heart and helps your body use glucose effectively.',
                ],
                [
                    'question' => 'When should you pause exercise and inform your parent?',
                    'options' => [
                        'When blood sugar is too low (< 90) or very high (> 250)',
                        'When the sky is blue',
                        'Whenever you wear sneakers',
                    ],
                    'correct_index' => 0,
                    'explanation' => 'Exercising with very low or very high glucose can be unsafe — always rest and check with your parent.',
                ],
                [
                    'question' => 'What two things are great to bring to sports practice?',
                    'options' => [
                        'Water and a quick snack approved by your parent',
                        'Only video games',
                        'A heavy pillow',
                    ],
                    'correct_index' => 0,
                    'explanation' => 'Staying hydrated and keeping a rescue snack nearby keeps every workout safe and fun.',
                ],
            ],
        ],
    ];

    public function __construct(
        private GamificationService $gamification
    ) {}

    public function show(Request $request): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Gamification is only available for kids mode accounts.'], 403);
        }

        $profile = $this->gamification->getOrCreateProfile($patient);

        $unclaimedGifts = $patient->xpTransactions()
            ->where('source_type', 'doctor_bonus')
            ->where('is_claimed', false)
            ->latest()
            ->get();

        $recentTransactions = $patient->xpTransactions()
            ->latest()
            ->limit(20)
            ->get();

        $nextLevelXp = $profile->current_level * GamificationService::XP_PER_LEVEL;
        $companionPayload = $this->buildCompanionsPayload($profile);

        return response()->json([
            'gamification' => $profile,
            'xp_to_next_level' => max(0, $nextLevelXp - $profile->total_xp),
            'unclaimed_gifts' => $unclaimedGifts,
            'recent_transactions' => $recentTransactions,
            'selected_companion' => $companionPayload['selected_companion'],
            'companions' => $companionPayload['companions'],
            'next_companion' => $companionPayload['next_companion'],
            'ai_avatar_quota' => $this->buildAiAvatarQuota($profile),
        ]);
    }

    public function selectCompanion(Request $request): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validKeys = array_column(self::COMPANIONS, 'key');

        $validated = $request->validate([
            'companion_key' => ['required', 'string', 'in:' . implode(',', $validKeys)],
        ]);

        $profile = $this->gamification->getOrCreateProfile($patient);
        $target = collect(self::COMPANIONS)->firstWhere('key', $validated['companion_key']);

        if ($profile->total_xp < $target['required_xp']) {
            $missing = $target['required_xp'] - $profile->total_xp;
            return response()->json([
                'message' => "Earn {$missing} more XP to unlock {$target['name']}!",
                'required_xp' => $target['required_xp'],
                'current_xp' => $profile->total_xp,
            ], 403);
        }

        $profile->setMeta('selected_companion', $target['key']);
        $freshProfile = $profile->fresh();
        $companionPayload = $this->buildCompanionsPayload($freshProfile);

        return response()->json([
            'message' => "{$target['name']} is now flying with you!",
            'gamification' => $freshProfile,
            'selected_companion' => $companionPayload['selected_companion'],
            'companions' => $companionPayload['companions'],
            'next_companion' => $companionPayload['next_companion'],
        ]);
    }

    public function claimGift(Request $request, XpTransaction $xpTransaction): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ((int) $xpTransaction->patient_id !== (int) $patient->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        if ($xpTransaction->is_claimed) {
            return response()->json(['message' => 'This gift has already been opened.'], 422);
        }

        $result = $this->gamification->claimGift($patient, $xpTransaction);

        return response()->json([
            'message' => 'Gift opened! XP added to your hero.',
            'result' => $result,
        ]);
    }


    public function submitGameScore(Request $request): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:0', 'max:100000'],
            'stage' => ['nullable', 'string', 'in:stage_1,stage_2'],
        ]);

        $profile = $this->gamification->getOrCreateProfile($patient);
        $stage = $validated['stage'] ?? 'stage_1';

        if ($stage === 'stage_2' && $profile->current_level < 5) {
            return response()->json([
                'message' => 'Reach Level 5 to unlock Stage 2: Glucose Defender!',
                'required_level' => 5,
                'current_level' => $profile->current_level,
            ], 403);
        }

        $isNewHighScore = $validated['score'] > $profile->game_high_score;

        if ($isNewHighScore) {
            $profile->update(['game_high_score' => $validated['score']]);
        }

        $xpPoints = min(45, max(10, (int) floor($validated['score'] / 20)));
        $stageLabel = $stage === 'stage_2' ? 'Stage 2 (Glucose Defender)' : 'Mini-game';

        $xp = $this->gamification->awardImmediate(
            $patient,
            'game',
            $xpPoints,
            null,
            "{$stageLabel} completed with score {$validated['score']}"
        );

        return response()->json([
            'message' => $isNewHighScore ? 'New High Score!' : 'Game score recorded.',
            'is_new_high_score' => $isNewHighScore,
            'game_high_score' => $profile->fresh()->game_high_score,
            'xp_awarded' => $xpPoints,
            'gamification' => $xp,
        ]);
    }

    public function updateAvatar(Request $request): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'avatar_base64' => ['nullable', 'string', 'required_without:ai_avatar_url'],
            'ai_avatar_url' => ['nullable', 'string', 'max:1000', 'required_without:avatar_base64'],
            'ai_avatar_prompt' => ['nullable', 'string', 'max:1000'],
        ]);

        $profile = $this->gamification->getOrCreateProfile($patient);
        $finalUrl = $validated['ai_avatar_url'] ?? null;

        if (! empty($validated['avatar_base64'])) {
            if (! preg_match('/^data:image\/(png|jpeg|webp);base64,(.+)$/s', $validated['avatar_base64'], $matches)) {
                return response()->json(['message' => 'Invalid avatar image format.'], 422);
            }

            $binary = base64_decode($matches[2], true);
            if ($binary === false || strlen($binary) > 5 * 1024 * 1024) {
                return response()->json(['message' => 'Invalid or oversized avatar image.'], 422);
            }

            $ext = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
            $filename = "hero_{$patient->id}_" . time() . ".{$ext}";
            Storage::disk('public')->put("avatars/{$filename}", $binary);

            if ($profile->ai_avatar_url && preg_match('/(hero_\d+_\d+\.(?:png|jpg|webp))$/', $profile->ai_avatar_url, $old)) {
                Storage::disk('public')->delete("avatars/{$old[1]}");
            }

            $finalUrl = url("/api/avatars/{$filename}");
        }

        $profile->update([
            'ai_avatar_url' => $finalUrl,
            'ai_avatar_prompt' => $validated['ai_avatar_prompt'] ?? $profile->ai_avatar_prompt,
        ]);

        return response()->json([
            'message' => 'Avatar updated successfully.',
            'gamification' => $profile->fresh(),
        ]);
    }

    public function serveAvatar(string $filename): BinaryFileResponse|JsonResponse
    {
        if (! preg_match('/^hero_\d+_\d+\.(png|jpg|webp)$/', $filename)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $path = Storage::disk('public')->path("avatars/{$filename}");
        if (! is_file($path)) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        return response()->file($path, [
            'Access-Control-Allow-Origin' => '*',
            'Cache-Control' => 'public, max-age=31536000',
        ]);
    }

    public function completeTutorial(Request $request): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $profile = $this->gamification->getOrCreateProfile($patient);

        if ($profile->has_completed_tutorial) {
            return response()->json([
                'message' => 'Tutorial already completed.',
                'gamification' => $profile,
            ]);
        }

        $profile->update(['has_completed_tutorial' => true]);

        $xp = $this->gamification->awardImmediate(
            $patient,
            'game',
            GamificationService::XP_REWARDS['tutorial'],
            null,
            'Completed welcome tutorial'
        );

        return response()->json([
            'message' => 'Tutorial completed! Welcome bonus awarded.',
            'gamification' => $profile->fresh(),
            'reward' => $xp,
        ]);
    }

    public function unlockItem(Request $request): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'item_key' => ['required', 'string', 'max:100'],
            'required_level' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $profile = $this->gamification->getOrCreateProfile($patient);
        $requiredLevel = $validated['required_level'] ?? 1;

        if ($profile->current_level < $requiredLevel) {
            return response()->json([
                'message' => "Reach level {$requiredLevel} to unlock this item.",
                'current_level' => $profile->current_level,
            ], 403);
        }

        $items = $profile->getMeta('items', []);
        if (! is_array($items)) {
            $items = [];
        }

        if (! in_array($validated['item_key'], $items, true)) {
            $items[] = $validated['item_key'];
            $profile->setMeta('items', array_values($items));
        }

        return response()->json([
            'message' => 'Item unlocked!',
            'unlocked_items' => $profile->fresh()->getMeta('items', []),
        ]);
    }

    public function exerciseReadiness(Request $request): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $latestToday = $patient->glucoseLogs()
            ->whereDate('logged_date', now()->toDateString())
            ->latest('logged_time')
            ->first();

        if (! $latestToday) {
            return response()->json([
                'can_exercise' => true,
                'status' => 'no_reading_today',
                'latest_reading' => null,
                'voice_key' => 'ready_check_sugar_reminder',
                'message' => 'Ready to play. Remember to log a glucose reading today.',
            ]);
        }

        $value = (float) $latestToday->reading_value;

        if ($value < 90) {
            return response()->json([
                'can_exercise' => false,
                'status' => 'low_glucose',
                'latest_reading' => $value,
                'voice_key' => 'stop_low_sugar',
                'message' => 'Blood glucose is too low for exercise. Please rest and inform your guardian.',
            ]);
        }

        if ($value > 250) {
            return response()->json([
                'can_exercise' => false,
                'status' => 'high_glucose',
                'latest_reading' => $value,
                'voice_key' => 'stop_high_sugar',
                'message' => 'Blood glucose is too high for exercise. Please hydrate, rest, and inform your guardian.',
            ]);
        }

        return response()->json([
            'can_exercise' => true,
            'status' => 'safe',
            'latest_reading' => $value,
            'voice_key' => 'ready_to_play',
            'message' => 'Blood glucose is in a safe range. Ready to start the workout.',
        ]);
    }

    public function completeCameraWorkout(Request $request): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $validated = $request->validate([
            'duration_seconds' => ['required', 'integer', 'min:10', 'max:1800'],
            'target_minutes' => ['nullable', 'integer', 'min:1', 'max:15'],
            'score' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'healthy_caught' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'sweets_dodged' => ['nullable', 'integer', 'min:0', 'max:5000'],
        ]);

        $targetMinutes = $validated['target_minutes'] ?? 2;
        $requiredSeconds = $targetMinutes * 60;
        $completedMinutes = (int) floor($validated['duration_seconds'] / 60);

        if ($validated['duration_seconds'] < $requiredSeconds) {
            return response()->json([
                'completed_target' => false,
                'message' => "Complete at least {$targetMinutes} minute(s) to earn workout XP.",
                'duration_seconds' => $validated['duration_seconds'],
                'required_seconds' => $requiredSeconds,
                'gamification' => null,
            ]);
        }

        $profile = $this->gamification->getOrCreateProfile($patient);
        $score = (int) ($validated['score'] ?? 0);
        $isNewHighScore = $score > $profile->game_high_score;

        if ($isNewHighScore) {
            $profile->update(['game_high_score' => $score]);
        }

        $xpPoints = min(60, $completedMinutes * 15);

        $xp = $this->gamification->awardImmediate(
            $patient,
            'game',
            $xpPoints,
            null,
            "Completed {$completedMinutes} min AR camera workout (Score: {$score})"
        );

        return response()->json([
            'completed_target' => true,
            'message' => 'Workout completed and XP awarded.',
            'completed_minutes' => $completedMinutes,
            'is_new_high_score' => $isNewHighScore,
            'gamification' => $xp,
        ], 201);
    }

    private function buildCompanionsPayload($profile): array
    {
        $totalXp = (int) $profile->total_xp;
        $selectedKey = (string) $profile->getMeta('selected_companion', 'labib_bot');
        $selectedDef = collect(self::COMPANIONS)->firstWhere('key', $selectedKey);

        if (! $selectedDef || $totalXp < $selectedDef['required_xp']) {
            $selectedKey = 'labib_bot';
        }

        $companions = array_map(function (array $c) use ($totalXp, $selectedKey) {
            $unlocked = $totalXp >= $c['required_xp'];
            return array_merge($c, [
                'unlocked' => $unlocked,
                'is_selected' => $c['key'] === $selectedKey,
                'xp_remaining' => max(0, $c['required_xp'] - $totalXp),
            ]);
        }, self::COMPANIONS);

        $nextCompanion = collect($companions)->firstWhere('unlocked', false);

        return [
            'selected_companion' => $selectedKey,
            'companions' => $companions,
            'next_companion' => $nextCompanion,
        ];
    }

    private function buildAiAvatarQuota($profile): array
    {
        $totalXp = (int) $profile->total_xp;
        $step = self::AI_AVATAR_XP_STEP;
        $earned = (int) floor($totalXp / $step);
        $used = (int) $profile->getMeta('ai_avatar_uses', 0);
        $remaining = max(0, $earned - $used);
        $nextMilestoneXp = ($earned + 1) * $step;

        return [
            'xp_step' => $step,
            'total_xp' => $totalXp,
            'earned' => $earned,
            'used' => $used,
            'remaining' => $remaining,
            'can_generate' => $remaining > 0,
            'next_milestone_xp' => $nextMilestoneXp,
            'xp_needed' => max(0, $nextMilestoneXp - $totalXp),
        ];
    }


    public function academyIndex(Request $request): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Academy is only available for kids mode accounts.'], 403);
        }

        $profile = $this->gamification->getOrCreateProfile($patient);
        $completedKeys = $profile->getMeta('completed_lessons', []);
        if (! is_array($completedKeys)) {
            $completedKeys = [];
        }

        $lessons = array_map(function (array $lesson) use ($completedKeys) {
            $publicQuestions = array_map(fn(array $q) => [
                'question' => $q['question'],
                'options' => $q['options'],
            ], $lesson['questions']);

            return [
                'key' => $lesson['key'],
                'title' => $lesson['title'],
                'subtitle' => $lesson['subtitle'],
                'badge' => $lesson['badge'],
                'icon' => $lesson['icon'],
                'color' => $lesson['color'],
                'duration' => $lesson['duration'],
                'xp_reward' => $lesson['xp_reward'],
                'video_url' => $lesson['video_url'],
                'slides' => $lesson['slides'],
                'questions' => $publicQuestions,
                'completed' => in_array($lesson['key'], $completedKeys, true),
            ];
        }, self::ACADEMY_LESSONS);

        return response()->json([
            'lessons' => $lessons,
            'progress' => $this->buildAcademyProgress($profile),
        ]);
    }

    public function submitAcademyQuiz(Request $request, string $lessonKey): JsonResponse
    {
        $patient = $this->resolveKidPatient($request);
        if (! $patient) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $lesson = collect(self::ACADEMY_LESSONS)->firstWhere('key', $lessonKey);
        if (! $lesson) {
            return response()->json(['message' => 'Lesson not found.'], 404);
        }

        $questionCount = count($lesson['questions']);

        $validated = $request->validate([
            'answers' => ['required', 'array', "size:{$questionCount}"],
            'answers.*' => ['required', 'integer', 'min:0', 'max:5'],
        ]);

        $score = 0;
        $feedback = [];

        foreach ($lesson['questions'] as $index => $q) {
            $chosen = (int) $validated['answers'][$index];
            $isCorrect = $chosen === (int) $q['correct_index'];
            if ($isCorrect) {
                $score++;
            }
            $feedback[] = [
                'question_index' => $index,
                'selected_index' => $chosen,
                'correct_index' => $q['correct_index'],
                'is_correct' => $isCorrect,
                'explanation' => $q['explanation'],
            ];
        }

        $passingScore = (int) ceil($questionCount * 0.66);
        $passed = $score >= $passingScore;

        $profile = $this->gamification->getOrCreateProfile($patient);
        $completedKeys = $profile->getMeta('completed_lessons', []);
        if (! is_array($completedKeys)) {
            $completedKeys = [];
        }

        $alreadyCompleted = in_array($lesson['key'], $completedKeys, true);
        $xpAwarded = 0;
        $gamificationResult = null;

        if ($passed && ! $alreadyCompleted) {
            $completedKeys[] = $lesson['key'];
            $profile->setMeta('completed_lessons', array_values(array_unique($completedKeys)));

            $xpAwarded = (int) $lesson['xp_reward'];
            $gamificationResult = $this->gamification->awardImmediate(
                $patient,
                'game',
                $xpAwarded,
                null,
                "Passed Academy quiz: {$lesson['title']}"
            );
        }

        $freshProfile = $profile->fresh();

        return response()->json([
            'lesson_key' => $lesson['key'],
            'score' => $score,
            'total' => $questionCount,
            'passed' => $passed,
            'already_completed' => $alreadyCompleted,
            'xp_awarded' => $xpAwarded,
            'message' => ! $passed
                ? "You got {$score}/{$questionCount}. Watch the lesson again and try one more time!"
                : ($alreadyCompleted
                    ? "Great practice! You scored {$score}/{$questionCount}."
                    : "Awesome job! You passed {$lesson['title']} and earned +{$xpAwarded} XP!"),
            'feedback' => $feedback,
            'gamification' => $gamificationResult,
            'progress' => $this->buildAcademyProgress($freshProfile),
        ]);
    }

    private function buildAcademyProgress($profile): array
    {
        $completedKeys = $profile->getMeta('completed_lessons', []);
        if (! is_array($completedKeys)) {
            $completedKeys = [];
        }

        $validKeys = array_column(self::ACADEMY_LESSONS, 'key');
        $validCompleted = array_values(array_intersect($validKeys, $completedKeys));
        $totalLessons = count(self::ACADEMY_LESSONS);

        return [
            'completed_count' => count($validCompleted),
            'total_lessons' => $totalLessons,
            'completed_keys' => $validCompleted,
            'percent' => $totalLessons > 0 ? (int) round((count($validCompleted) / $totalLessons) * 100) : 0,
        ];
    }

    private function resolveKidPatient(Request $request): ?Patient
    {
        $patient = $request->user()?->patient;

        if (! $patient || $patient->ui_mode !== 'kids') {
            return null;
        }

        return $patient;
    }
}
