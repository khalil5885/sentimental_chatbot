<?php

namespace App\Http\Controllers;

use App\Models\Chat;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class AdminController extends Controller
{
   
    public function dashboard()
    {
        $stats = [
            'total_users' => User::count(),
            'total_chats' => Chat::count(),
            'total_messages' => Message::count(),
            'emotion_distribution' => Message::whereNotNull('emotion')
                ->select('emotion', DB::raw('count(*) as count'))
                ->groupBy('emotion')
                ->get(),
            'recent_chats' => Chat::with('user')->latest()->limit(10)->get(),
        ];

        return response()->json($stats);
    }

    public function users()
    {
        return response()->json(
            User::withCount('chats')->paginate(20)
        );
    }

    public function conversations()
    {
        return response()->json(
            Chat::with(['user', 'messages'])->latest()->paginate(20)
        );
    }
}