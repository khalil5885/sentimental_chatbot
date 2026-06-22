<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\KnowledgeBaseController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\EmotionController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;

// ─── Local Emotion Detection Test ─────────────────
Route::get('/test-emotion', function () {
    try {
        $url = rtrim(env('EMOTION_API_URL', 'http://127.0.0.1:5000'), '/') . '/detect';

        $response = Http::timeout(60)->post($url, [
            'text' => 'Je suis vraiment frustré par votre service'
        ]);
        return $response->json();
    } catch (\Illuminate\Http\Client\ConnectionException $e) {
        return response()->json([
            'error' => 'Emotion server not running',
            'message' => 'Check EMOTION_API_URL and make sure the emotion service is running.',
            'details' => $e->getMessage()
        ], 503);
    }
});

Route::middleware(['auth:sanctum'])->group(function () {

    // ─── User ──────────────────────────────────────
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/user/me', function (Request $request) {
        return $request->user();
    });

    // ─── Chats ─────────────────────────────────────
    Route::get('/chats', [ChatController::class, 'index']);
    Route::post('/chats', [ChatController::class, 'store']);
    Route::get('/chats/{chat}', [ChatController::class, 'show']);
    Route::delete('/chats/{chat}', [ChatController::class, 'destroy']);

    // ─── Messages ──────────────────────────────────
    Route::get('/chats/{chat}/messages', [MessageController::class, 'index']);   // ← ADDED
    Route::post('/chats/{chat}/messages', [MessageController::class, 'store']);

    // ─── Knowledge Base (user search) ──────────────
    Route::get('/knowledge-base/search', [KnowledgeBaseController::class, 'search']);

    // ─── Emotion Detection (local) ─────────────────
    Route::post('/emotion/detect', [EmotionController::class, 'detect']);

    // ─── Admin Routes ─────────────────────────────
    Route::middleware(['admin'])->prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard']);
        Route::get('/users', [AdminController::class, 'users']);
        Route::get('/conversations', [AdminController::class, 'conversations']);

        Route::get('/knowledge-base', [KnowledgeBaseController::class, 'index']);
        Route::post('/knowledge-base', [KnowledgeBaseController::class, 'store']);
        Route::put('/knowledge-base/{knowledgeBase}', [KnowledgeBaseController::class, 'update']);
        Route::delete('/knowledge-base/{knowledgeBase}', [KnowledgeBaseController::class, 'destroy']);
    });
});
