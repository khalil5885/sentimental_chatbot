<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Message;
use App\Services\EmotionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MessageController extends Controller
{
    public function index(Chat $chat)
    {
        $this->authorize('view', $chat);

        return response()->json(
            $chat->messages()->orderBy('created_at')->get()
        );
    }

    public function store(Request $request, Chat $chat)
    {
        $this->authorize('view', $chat);

        $request->validate(['message' => 'required|string']);

        // Save user message
        $userMessage = Message::create([
            'chat_id' => $chat->id,
            'sender' => 'user',
            'message' => $request->message,
        ]);

        // Detect emotion
        $emotionData = EmotionService::detect($request->message);
        $userMessage->update([
            'emotion' => $emotionData['emotion'],
            'emotion_score' => $emotionData['score'],
        ]);

        // Get AI response with emotion-adapted prompt
        $aiResponse = $this->getAiResponse($request->message, $emotionData['emotion']);

        // Save bot message
        $botMessage = Message::create([
            'chat_id' => $chat->id,
            'sender' => 'bot',
            'message' => $aiResponse,
        ]);

        return response()->json([
            'user_message' => $userMessage,
            'bot_message' => $botMessage,
            'emotion' => $emotionData,
        ]);
    }

    private function getAiResponse(string $message, string $emotion): string
    {
        $systemPrompts = [
            'angry' => 'The user is angry. Respond calmly, acknowledge their frustration, and offer a solution.',
            'frustrated' => 'The user is frustrated. Be patient, empathetic, and guide them step by step.',
            'sad' => 'The user is sad. Be warm, supportive, and offer encouragement.',
            'stress' => 'The user is stressed. Keep responses brief, clear, and reassuring.',
            'happy' => 'The user is happy. Match their positive energy and be enthusiastic.',
            'satisfied' => 'The user is satisfied. Acknowledge their satisfaction and offer additional help.',
            'neutral' => 'Respond normally and helpfully.',
        ];

        $systemPrompt = $systemPrompts[$emotion] ?? $systemPrompts['neutral'];

        // Use Groq API (llama-3.3-70b-versatile)
        $apiKey = env('GROQ_API_KEY');

        if (!$apiKey) {
            Log::error('GROQ_API_KEY is not set in .env');
            return 'Configuration error: AI service is not configured.';
        }

        $startTime = microtime(true);

        $response = Http::withToken($apiKey)
            ->timeout(30)
            ->post('https://api.groq.com/openai/v1/chat/completions', [
                'model'       => 'llama-3.3-70b-versatile',
                'messages'    => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user',   'content' => $message],
                ],
                'max_tokens'  => 500,
                'temperature' => 0.7,
            ]);

        $duration = round((microtime(true) - $startTime) * 1000);
        Log::info("Groq API response: {$duration}ms, status: {$response->status()}");

        if (!$response->successful()) {
            Log::error('Groq API error', [
                'status' => $response->status(),
                'body'   => $response->body(),
            ]);
            return 'Sorry, I could not process that. (AI service error ' . $response->status() . ')';
        }

        return $response->json('choices.0.message.content') ?? 'Sorry, I could not process that.';
    }
}