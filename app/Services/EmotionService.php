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

            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . env('HUGGINGFACE_API_KEY'),
            ])->timeout(10)->post(
                'https://api-inference.huggingface.co/models/SamLowe/roberta-base-go_emotions',
                [
                    'inputs' => $text
                ]
            );

            if ($response->successful()) {

                $result = $response->json();

                if (!empty($result[0])) {

                    $sorted = collect($result[0])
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

                        'source' => 'huggingface',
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