<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        $chats = $user->chats()
            ->with(['messages' => fn($q) => $q->latest()->limit(1)])
            ->latest()
            ->get();

        return response()->json($chats);
    }

    public function store(Request $request)
    {
        $request->validate(['title' => 'nullable|string|max:255']);

        $chat = Chat::create([
            'user_id' => Auth::id(),
            'title' => $request->title ?? 'New Conversation',
        ]);

        return response()->json($chat, 201);
    }

    public function show(Chat $chat)
    {
        $this->authorize('view', $chat);

        return response()->json(
            $chat->load('messages')
        );
    }

    public function destroy(Chat $chat)
    {
        $this->authorize('delete', $chat);
        $chat->delete();

        return response()->noContent();
    }
}