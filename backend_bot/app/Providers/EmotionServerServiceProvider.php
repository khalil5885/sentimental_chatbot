<?php

namespace App\Providers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Http;

class EmotionServerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Only auto-start in local environment
        if (!app()->environment('local')) {
            return;
        }

        // Skip console commands (prevents loop)
        if (app()->runningInConsole()) {
            return;
        }

        // Skip if already running
        if ($this->isServerRunning()) {
            return;
        }

        // Auto-start disabled per request
        // $this->startEmotionServer();
    }

    private function isServerRunning(): bool
    {
        try {
            $url = rtrim(env('EMOTION_API_URL', 'http://127.0.0.1:5000'), '/') . '/health';
            $response = Http::timeout(2)->get($url);
            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }

    private function startEmotionServer(): void
    {
        $pythonPath = config('services.emotion.python_path', 'python');
        $scriptPath = base_path('emotion_api.py');
        $logPath = storage_path('logs/emotion_server.log');

        if (!file_exists($scriptPath)) {
            Log::warning('emotion_api.py not found. Skipping auto-start.');
            return;
        }

        // Windows background process (hidden, no window)
        $command = 'start /B "" "' . $pythonPath . '" "' . $scriptPath . '" > "' . $logPath . '" 2>&1';
        pclose(popen($command, 'r'));

        Log::info('Emotion server auto-started');
    }
}
