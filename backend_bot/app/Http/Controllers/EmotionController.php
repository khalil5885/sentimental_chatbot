<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class EmotionController extends Controller
{
    public function detect(Request $request)
    {
        $request->validate([
            'text' => 'required|string|max:1000',
        ]);

        $text = $request->input('text');

        try {
            $url = rtrim(env('EMOTION_API_URL', 'http://127.0.0.1:5000'), '/') . '/detect';
            $response = Http::timeout(30)->post($url, [
                'text' => $text
            ]);

            if (!$response->successful()) {
                return response()->json([
                    'error'   => 'Emotion server returned an error',
                    'status'  => $response->status(),
                    'message' => 'Check that the Python Flask server is running',
                ], 502);
            }

            $emotions = $response->json();

            if (!is_array($emotions) || empty($emotions)) {
                return response()->json(['error' => 'Invalid response from emotion server'], 502);
            }

            // Get the top emotion
            $topEmotion = $emotions[0]['label'] ?? 'neutral';
            $topScore = $emotions[0]['score'] ?? 0;

            return response()->json([
                'text'       => $text,
                'emotions'   => $emotions,
                'top_emotion' => $topEmotion,
                'confidence' => $topScore,
            ]);

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return response()->json([
                'error'   => 'Emotion detection service unavailable',
                'message' => 'Ensure the Python server is running on port 5000'
            ], 503);
        }
    }
}