<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class EmotionService
{
    /**
     * Detect emotion from French text
     */
    public static function detect(string $text): array
    {
        try {
            $emotionUrl = rtrim(env('EMOTION_API_URL', 'http://127.0.0.1:5000'), '/') . '/detect';

            $startTime = microtime(true);

            $response = Http::timeout(15)->post($emotionUrl, ['text' => $text]);

            $duration = round((microtime(true) - $startTime) * 1000);
            Log::info("Emotion detection: {$duration}ms, status: {$response->status()}");

            if ($response->successful()) {

                // Local Flask server returns a flat array: [{'label':..., 'score':...}, ...]
                $result = $response->json();

                if (!empty($result) && is_array($result)) {

                    $sorted = collect($result)
                        ->sortByDesc('score')
                        ->values();

                    $top = $sorted->first();

                    return [
                        'emotion' => self::mapEmotion($top['label'] ?? 'neutral'),

                        'score' => round($top['score'] ?? 0, 4),

                        'confidence' => self::getConfidenceLevel(
                            $top['score'] ?? 0
                        ),

                        'all_emotions' => $sorted->map(function ($item) {

                            return [
                                'emotion' => self::mapEmotion(
                                    $item['label']
                                ),

                                'label' => $item['label'],

                                'score' => round(
                                    $item['score'],
                                    4
                                ),
                            ];

                        })->toArray(),

                        'source' => 'local-flask',
                    ];
                }
            }

        } catch (\Exception $e) {

            Log::warning(
                'Emotion detection failed: ' . $e->getMessage()
            );
        }

        /**
         * Fallback if API fails
         */
        return self::fallbackDetection($text);
    }

    /**
     * Map AI labels to project labels
     */
    private static function mapEmotion(string $label): string
    {
        $map = [

            // Anger related
            'anger' => 'angry',
            'annoyance' => 'frustrated',
            'disapproval' => 'frustrated',

            // Happiness
            'joy' => 'happy',
            'amusement' => 'happy',
            'approval' => 'satisfied',
            'gratitude' => 'satisfied',
            'love' => 'happy',
            'optimism' => 'happy',

            // Sadness
            'sadness' => 'sad',
            'disappointment' => 'sad',
            'grief' => 'sad',
            'remorse' => 'sad',

            // Stress / fear
            'fear' => 'stress',
            'nervousness' => 'stress',
            'confusion' => 'stress',

            // Neutral
            'neutral' => 'neutral',
            'realization' => 'neutral',
            'curiosity' => 'neutral',
        ];

        return $map[strtolower($label)] ?? 'neutral';
    }

    /**
     * Confidence level
     */
    private static function getConfidenceLevel(float $score): string
    {
        return match (true) {

            $score >= 0.85 => 'high',

            $score >= 0.60 => 'medium',

            default => 'low',
        };
    }

    /**
     * Simple fallback detection
     */
    private static function fallbackDetection(string $text): array
    {
        $text = strtolower($text);

        $keywords = [

            'angry' => [
                'colère',
                'furieux',
                'inadmissible',
                'nul',
                'horrible',
                'marre',
            ],

            'frustrated' => [
                'frustré',
                'bloqué',
                'compliqué',
                'ça marche pas',
                'problème',
            ],

            'sad' => [
                'triste',
                'déçu',
                'malheureux',
                'déprimé',
            ],

            'stress' => [
                'stressé',
                'anxieux',
                'pression',
                'fatigué',
            ],

            'happy' => [
                'heureux',
                'génial',
                'super',
                'excellent',
            ],

            'satisfied' => [
                'merci',
                'parfait',
                'résolu',
                'satisfait',
            ],
        ];

        foreach ($keywords as $emotion => $words) {

            foreach ($words as $word) {

                if (str_contains($text, $word)) {

                    return [
                        'emotion' => $emotion,
                        'score' => 0.70,
                        'confidence' => 'medium',
                        'all_emotions' => [],
                        'source' => 'fallback-keywords',
                    ];
                }
            }
        }

        return [
            'emotion' => 'neutral',
            'score' => 0.50,
            'confidence' => 'low',
            'all_emotions' => [],
            'source' => 'fallback-neutral',
        ];
    }
}