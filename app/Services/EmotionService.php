<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class EmotionService
{
    private static function getPythonUrl(): string
    {
        return env('EMOTION_API_URL', 'http://127.0.0.1:7000');
    }

    private const EMOTION_MAP = [
        'admiration'     => 'satisfied',
        'amusement'      => 'happy',
        'anger'          => 'angry',
        'annoyance'      => 'frustrated',
        'approval'       => 'satisfied',
        'caring'         => 'satisfied',
        'confusion'      => 'frustrated',
        'curiosity'      => 'neutral',
        'desire'         => 'happy',
        'disappointment' => 'sad',
        'disapproval'    => 'frustrated',
        'disgust'        => 'angry',
        'embarrassment'  => 'sad',
        'excitement'     => 'happy',
        'fear'           => 'stress',
        'gratitude'      => 'satisfied',
        'grief'          => 'sad',
        'joy'            => 'happy',
        'love'           => 'happy',
        'nervousness'    => 'stress',
        'neutral'        => 'neutral',
        'optimism'       => 'happy',
        'pride'          => 'satisfied',
        'realization'    => 'neutral',
        'relief'         => 'satisfied',
        'remorse'        => 'sad',
        'sadness'        => 'sad',
        'surprise'       => 'surprised',
    ];

    public static function detect(string $text): array
    {
        $cacheKey = 'emotion_' . md5($text);

        return Cache::remember($cacheKey, 3600, function () use ($text) {
            $local = self::detectFromLocalServer($text);
            if ($local !== null) {
                return $local;
            }

            Log::warning('EmotionService: Local server unavailable, using keyword fallback.');
            return self::keywordDetect($text);
        });
    }

    private static function detectFromLocalServer(string $text): ?array
    {
        try {
            $response = Http::timeout(10)->post(self::getPythonUrl() . '/detect', [
                'text' => $text,
            ]);

            if (!$response->successful()) {
                return null;
            }

            $body    = $response->json();
            $results = $body['results'] ?? [];

            if (empty($results)) {
                return null;
            }

            $top = $results[0];

            $groupedScores = [];
            foreach ($results as $item) {
                $mapped = self::mapEmotion($item['label']);
                $groupedScores[$mapped] = ($groupedScores[$mapped] ?? 0) + $item['score'];
            }

            arsort($groupedScores);
            $topMapped = array_key_first($groupedScores);
            $topScore  = $groupedScores[$topMapped];

            $total = array_sum($groupedScores);
            $allEmotions = array_map(fn($e, $s) => [
                'emotion' => $e,
                'score'   => round($s / $total, 4),
            ], array_keys($groupedScores), array_values($groupedScores));

            return [
                'emotion'      => $topMapped,
                'score'        => round($topScore / $total, 4),
                'confidence'   => self::getConfidenceLevel($topScore / $total),
                'all_emotions' => $allEmotions,
                'raw_label'    => $top['label'],
                'raw_score'    => $top['score'],
                'source'       => 'local-python',
            ];
        } catch (\Exception $e) {
            Log::warning('EmotionService: Local Python server error: ' . $e->getMessage());
            return null;
        }
    }

    private static function mapEmotion(string $label): string
    {
        return self::EMOTION_MAP[strtolower($label)] ?? 'neutral';
    }

    private static function getConfidenceLevel(float $score): string
    {
        return match(true) {
            $score >= 0.75 => 'élevé',
            $score >= 0.50 => 'moyen',
            default        => 'faible',
        };
    }

    private static function keywordDetect(string $text): array
    {
        $lower = strtolower($text);

        $keywords = [
            'angry' => [
                'words' => [
                    'en colère', 'furieux', 'furie', 'rage', 'énervé', 'agacé', 'irrité',
                    'hors de moi', 'je déteste', 'insupportable', 'inacceptable',
                    'excédé', 'outré', 'je hais', 'marre', 'ras le bol',
                    'putain', 'merde', 'bordel', 'nul', 'idiot', 'con',
                    'révoltant', 'scandaleux', 'injuste', 'inadmissible',
                ],
                'weight' => 1.0,
            ],
            'frustrated' => [
                'words' => [
                    'frustré', 'frustration', 'compliqué', 'difficile',
                    'ça marche pas', 'ça ne marche pas', 'ne fonctionne pas',
                    'impossible', 'pourquoi ça', 'cassé', 'inutile',
                    'je comprends pas', "j'arrive pas", 'bloqué', 'coincé',
                    'pas moyen', 'rien ne marche', 'toujours pareil',
                    'encore en panne', 'encore une fois', 'zéro résultat',
                ],
                'weight' => 0.9,
            ],
            'sad' => [
                'words' => [
                    'triste', 'tristesse', 'déprimé', 'dépression', 'je pleure',
                    'malheureux', 'seul', 'solitude', 'manque', 'blessé',
                    'déçu', 'déception', 'regret', 'sans espoir', 'désespéré',
                    'chagrin', 'peine', 'douleur', 'je souffre', 'perdu',
                    'abandonné', 'incompris', 'vide intérieur', 'déprimant',
                    'ça me manque', 'je me sens mal', 'mal dans ma peau',
                ],
                'weight' => 1.0,
            ],
            'stress' => [
                'words' => [
                    'stressé', 'stress', 'anxieux', 'anxiété', 'inquiet',
                    'panique', 'débordé', 'nerveux', 'peur', 'effrayé',
                    'tendu', 'sous pression', 'épuisé', 'burnout',
                    "j'arrive plus", 'trop de travail', 'je craque',
                    'à bout', 'angoisse', 'angoissé', 'oppressé',
                    'submergé', 'je tiens plus', 'je supporte plus',
                    'trop de pression', 'je vais craquer',
                ],
                'weight' => 1.0,
            ],
            'happy' => [
                'words' => [
                    'heureux', 'heureuse', 'content', 'contente', 'super',
                    'génial', 'formidable', 'excité', 'joie', 'merveilleux',
                    'fantastique', 'ravi', 'ravie', 'enchantée', 'je suis bien',
                    'ça va très bien', 'parfait', 'top', 'excellent',
                    'trop bien', 'trop content', 'aux anges', 'épanoui',
                    'je suis trop heureux', 'quelle bonne nouvelle',
                ],
                'weight' => 1.0,
            ],
            'satisfied' => [
                'words' => [
                    'satisfait', 'merci', 'merci beaucoup', 'utile',
                    'bien joué', 'ça marche', 'résolu', 'réglé',
                    'nickel', 'impeccable', 'je vous remercie',
                    'très bien', 'compris', 'ça fonctionne',
                    'problème résolu', 'super aide', 'vous mavez aidé',
                    'ça ma aidé', 'je suis satisfait', 'bien reçu',
                ],
                'weight' => 0.8,
            ],
            'surprised' => [
                'words' => [
                    'surpris', 'surprise', 'choqué', 'incroyable',
                    "je n'y croyais pas", 'vraiment', 'sérieusement',
                    "je n'arrive pas à croire", 'inattendu',
                    'quelle surprise', 'pas possible', 'sans blague',
                    'waouh', 'oh la la', 'ça alors', 'je suis étonné',
                ],
                'weight' => 0.8,
            ],
            'neutral' => [
                'words' => [
                    'bonjour', 'bonsoir', 'salut', 'allô', 'bonne journée',
                    'comment ça va', 'ça va', 'bien merci', "j'ai une question",
                    'pouvez vous', 'pourriez vous', 'je voudrais savoir',
                    'renseignement', 'information', "s'il vous plaît",
                ],
                'weight' => 0.5,
            ],
        ];

        $negations = [
            'pas', 'ne', 'non', 'jamais', 'aucun', 'sans',
            'ni', 'rien', 'plus', 'nullement', 'guère',
        ];

        $scores = [];

        foreach ($keywords as $emotion => $config) {
            $matchCount = 0;
            foreach ($config['words'] as $word) {
                if (str_contains($lower, $word)) {
                    $pos    = strpos($lower, $word);
                    $before = substr($lower, max(0, $pos - 30), 30);
                    $negated = false;

                    foreach ($negations as $neg) {
                        if (str_contains($before, $neg . ' ')) {
                            $negated = true;
                            break;
                        }
                    }

                    if (!$negated) {
                        $matchCount++;
                    }
                }
            }

            if ($matchCount > 0) {
                $scores[$emotion] = min(0.95, 0.60 + ($matchCount * 0.10)) * $config['weight'];
            }
        }

        if (empty($scores)) {
            return [
                'emotion'      => 'neutral',
                'score'        => 0.5,
                'confidence'   => 'faible',
                'all_emotions' => [],
                'raw_label'    => null,
                'raw_score'    => null,
                'source'       => 'keyword-fr',
            ];
        }

        arsort($scores);
        $topEmotion = array_key_first($scores);
        $topScore   = $scores[$topEmotion];

        $total = array_sum($scores);
        $allEmotions = array_map(fn($e, $s) => [
            'emotion' => $e,
            'score'   => round($s / $total, 4),
        ], array_keys($scores), array_values($scores));

        return [
            'emotion'      => $topEmotion,
            'score'        => round($topScore / $total, 4),
            'confidence'   => self::getConfidenceLevel($topScore / $total),
            'all_emotions' => $allEmotions,
            'raw_label'    => null,
            'raw_score'    => null,
            'source'       => 'keyword-fr',
        ];
    }
}