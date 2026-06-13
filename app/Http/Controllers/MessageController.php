<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Message;
use App\Services\EmotionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;

class MessageController extends Controller
{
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

        // Use OpenAI or any LLM API
        $response = Http::withToken(env('OPENAI_API_KEY'))
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-4o-mini',
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $message],
                ],
                'max_tokens' => 500,
            ]);

        return $response->json('choices.0.message.content') ?? 'Sorry, I could not process that.';
    }
}