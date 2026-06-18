<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\KnowledgeBaseController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\EmotionController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Request;

// ─── Public / Test Routes ─────────────────────────
Route::get('/test-emotion', function () {
    try {
        $response = Http::timeout(60)->post('http://127.0.0.1:7000/detect', [
            'text' => 'Je suis vraiment frustré par votre service'
        ]);
        return $response->json();
    } catch (\Illuminate\Http\Client\ConnectionException $e) {
        return response()->json([
            'error' => 'Emotion server not running',
            'message' => 'Run: emotion_env\Scripts\activate && python emotion_api.py',
            'details' => $e->getMessage()
        ], 503);
    }
});

// ─── Token-Based Auth Routes (Sanctum) ────────────
Route::middleware(['auth:sanctum'])->group(function () {
    
    // User info
    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    // ─── Chats ─────────────────────────────────────
    Route::get('/chats', [ChatController::class, 'index']);
    Route::post('/chats', [ChatController::class, 'store']);
    Route::get('/chats/{chat}', [ChatController::class, 'show']);
    Route::delete('/chats/{chat}', [ChatController::class, 'destroy']);
    Route::get('/chats/{chat}/messages', [MessageController::class, 'index']);

    // ─── Messages ──────────────────────────────────
    Route::post('/chats/{chat}/messages', [MessageController::class, 'store']);

    // ─── Knowledge Base (user search) ──────────────
    Route::get('/knowledge-base/search', [KnowledgeBaseController::class, 'search']);
    
    // ─── Emotion Detection ─────────────────────────
    Route::post('/emotion/detect', [EmotionController::class, 'detect']);

    // ─── Admin Routes ─────────────────────────────
    Route::middleware(['admin'])->prefix('admin')->group(function () {
        Route::get('/dashboard', [AdminController::class, 'dashboard']);
        Route::get('/users', [AdminController::class, 'users']);
        Route::get('/conversations', [AdminController::class, 'conversations']);
        
        Route::get('/knowledge-base', [KnowledgeBaseController::class, 'index']);
        Route::post('/knowledge-base', [KnowledgeBaseController::class, 'store']);
    });
});