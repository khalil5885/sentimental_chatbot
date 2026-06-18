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
            $response = Http::timeout(30)->post('http://127.0.0.1:7000/detect', [
                'text' => $text
            ]);

            $emotions = $response->json();

            // Get the top emotion
            $topEmotion = $emotions[0]['label'] ?? 'neutral';
            $topScore = $emotions[0]['score'] ?? 0;

            return response()->json([
                'text' => $text,
                'emotions' => $emotions,
                'top_emotion' => $topEmotion,
                'confidence' => $topScore,
            ]);

        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            return response()->json([
                'error' => 'Emotion detection service unavailable',
                'message' => 'Ensure the Python server is running on port 5000'
            ], 503);
        }
    }
}