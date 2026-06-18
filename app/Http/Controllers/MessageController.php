<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Message;
use App\Services\EmotionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Models\KnowledgeBase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
class MessageController extends Controller
{
    public function index(Chat $chat)
    {
        $this->authorize('view', $chat);
        
        $messages = $chat->messages()
            ->orderBy('created_at', 'asc')
            ->get();
            
        return response()->json($messages);
    }
   public function store(Request $request, Chat $chat)
 {
     \Log::info('Message store attempt', [
        'user_id' => auth()->id(),
        'user_role' => auth()->user()?->role,
        'chat_id' => $chat->id,
        'chat_user_id' => $chat->user_id,
    ]);

    $this->authorize('view', $chat);

    $request->validate([
        'message' => 'required|string|max:1000'
    ]);

    // Save user message
    $userMessage = Message::create([
        'chat_id' => $chat->id,
        'sender'  => 'user',
        'message' => $request->message,
    ]);

    /**
     * -------------------------------------------------
     * Emotion Detection
     * -------------------------------------------------
     */
    $emotionData = EmotionService::detect(
        $request->message
    );

    $userMessage->update([
        'emotion'       => $emotionData['emotion'],
        'emotion_score' => $emotionData['score'],
    ]);

    /**
     * -------------------------------------------------
     * Chat History
     * -------------------------------------------------
     */
    $history = $chat->messages()
        ->where('id', '!=', $userMessage->id)
        ->latest()
        ->limit(10)
        ->get()
        ->reverse()
        ->map(fn($m) => [
            'role' => $m->sender === 'user'
                ? 'user'
                : 'assistant',

            'content' => $m->message,
        ])
        ->values()
        ->toArray();

    /**
     * -------------------------------------------------
     * Knowledge Base Search
     * -------------------------------------------------
     */

    $keywords = explode(
        ' ',
        strtolower($request->message)
    );

    $knowledge = KnowledgeBase::query()

        ->where(function ($query) use ($keywords) {

            foreach ($keywords as $word) {

                if (strlen($word) < 3) {
                    continue;
                }

                $query->orWhere(
                    'title',
                    'like',
                    '%' . $word . '%'
                );

                $query->orWhere(
                    'content',
                    'like',
                    '%' . $word . '%'
                );
            }
        })

        ->limit(3)
        ->get();

    /**
     * -------------------------------------------------
     * Build Knowledge Context
     * -------------------------------------------------
     */

    $knowledgeContext = '';

    foreach ($knowledge as $item) {

        $knowledgeContext .=
            "Title: {$item->title}\n" .
            "Content: {$item->content}\n\n";
    }

    /**
     * -------------------------------------------------
     * Build AI Messages
     * -------------------------------------------------
     */

    $systemPrompt =
        $this->getSystemPrompt(
            $emotionData['emotion']
        );

    if (!empty($knowledgeContext)) {

        $systemPrompt .=
            "\n\nUse this company information if relevant:\n" .
            $knowledgeContext;
    }

    $messages = [
        [
            'role' => 'system',
            'content' => $systemPrompt,
        ],

        ...$history,

        [
            'role' => 'user',
            'content' => $request->message,
        ],
    ];

    /**
     * -------------------------------------------------
     * AI Request
     * -------------------------------------------------
     */

    $response = Http::withToken(
            env('GROQ_API_KEY')
        )
        ->timeout(20)
        ->post(
            'https://api.groq.com/openai/v1/chat/completions',
            [
                'model' => 'llama-3.3-70b-versatile',

                'messages' => $messages,

                'max_tokens' => 500,

                'temperature' => 0.7,
            ]
        );

    /**
     * -------------------------------------------------
     * Handle AI Failure
     * -------------------------------------------------
     */

    if (!$response->successful()) {

        return response()->json([
            'error' => 'AI response failed',
            'details' => $response->json(),
        ], 500);
    }

    $aiResponse =
        $response->json(
            'choices.0.message.content'
        ) ?? $this->fallback();

    /**
     * -------------------------------------------------
     * Save Bot Message
     * -------------------------------------------------
     */

    $botMessage = Message::create([
        'chat_id' => $chat->id,
        'sender'  => 'bot',
        'message' => trim($aiResponse),
    ]);

    /**
     * -------------------------------------------------
     * Return Response
     * -------------------------------------------------
     */

    return response()->json([
        'user_message' => $userMessage,
        'bot_message' => $botMessage,
        'emotion' => $emotionData,
        'knowledge_used' => $knowledge->count(),
    ]);
}

    private function getSystemPrompt(string $emotion): string
    {
        $prompts = [
            'angry'      => "L'utilisateur est en colère. Réponds calmement en français, reconnais sa frustration et propose une solution.",
            'frustrated' => "L'utilisateur est frustré. Sois patient, empathique et guide-le étape par étape en français.",
            'sad'        => "L'utilisateur est triste. Sois chaleureux, bienveillant et encourage-le en français.",
            'stress'     => "L'utilisateur est stressé. Garde tes réponses brèves, claires et rassurantes en français.",
            'happy'      => "L'utilisateur est heureux. Partage son énergie positive et sois enthousiaste en français.",
            'satisfied'  => "L'utilisateur est satisfait. Reconnais sa satisfaction et propose une aide supplémentaire en français.",
            'surprised'  => "L'utilisateur est surpris. Réponds avec enthousiasme et explique les choses clairement en français.",
            'neutral'    => "Tu es un assistant bienveillant. Réponds toujours en français de manière utile et naturelle.",
        ];

        return $prompts[$emotion] ?? $prompts['neutral'];
    }

    private function fallback(): string
    {
        return "Désolé, je ne peux pas répondre pour le moment. Veuillez réessayer.";
    }
}