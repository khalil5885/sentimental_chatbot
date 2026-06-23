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
        // 1. Try French keyword fallback first (more reliable for French)
        $fallback = self::fallbackDetection($text);
        if ($fallback['source'] === 'fallback-keywords') {
            return $fallback;
        }

        // 2. If no keywords matched, use the AI model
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
                'pas content',
                'pas contente',
                'énervé',
                'énervée',
                'agacé',
                'agacée',
                'exaspéré',
                'exaspérée',
                'rage',
                'rager',
            ],

            'frustrated' => [
                'frustré',
                'frustrée',
                'bloqué',
                'bloquée',
                'compliqué',
                'ça marche pas',
                'problème',
                'galère',
                'pénible',
                'difficile',
                'impossible',
                'coincé',
                'coincée',
            ],

            'sad' => [
                'triste',
                'déçu',
                'déçue',
                'malheureux',
                'malheureuse',
                'déprimé',
                'déprimée',
                'pleurer',
                'pleure',
                'chagrin',
                'peine',
                'mal',
                'souffre',
                'souffrir',
            ],

            'stress' => [
                'stressé',
                'stressée',
                'anxieux',
                'anxieuse',
                'pression',
                'fatigué',
                'fatiguée',
                'panique',
                'angoisse',
                'angoissé',
                'angoissée',
                'overwhelmed',
                'débordé',
                'débordée',
            ],

            'happy' => [
                'heureux',
                'heureuse',
                'génial',
                'super',
                'excellent',
                'formidable',
                'magnifique',
                'gai',
                'gaie',
                'content',
                'contente',
                'joie',
                'sourire',
                'rire',
                'rigoler',
                'amour',
                'adore',
                'admirer',
            ],

            'satisfied' => [
                'merci',
                'parfait',
                'résolu',
                'satisfait',
                'satisfaite',
                'bravo',
                'bien joué',
                'excellent travail',
                'nickel',
                'top',
                'cool',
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