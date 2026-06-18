<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class EmotionServer extends Command
{
    protected $signature = 'emotion:serve {--stop}';
    protected $description = 'Start or stop the local Python emotion detection API';

    public function handle(): int
    {
        if ($this->option('stop')) {
            return $this->stopServer();
        }

        if ($this->isRunning()) {
            $this->warn('Emotion server already running.');
            return 0;
        }

        $this->startServer();
        return 0;
    }

    private function startServer(): void
    {
        $pythonPath = config('services.emotion.python_path', 'python');
        $scriptPath = base_path('emotion_api.py');
        $logPath = storage_path('logs/emotion_server.log');

        if (!file_exists($scriptPath)) {
            $this->error("Script not found: {$scriptPath}");
            return;
        }

        $this->info('Starting emotion server...');

        if (PHP_OS_FAMILY === 'Windows') {
            // Windows: use start /B to run in background
            $command = "start /B \"EmotionAPI\" \"{$pythonPath}\" \"{$scriptPath}\" > \"{$logPath}\" 2>&1";
            pclose(popen($command, 'r'));
        } else {
            // Linux/Mac
            $command = "nohup {$pythonPath} {$scriptPath} > {$logPath} 2>&1 &";
            exec($command);
        }

        // Wait for server to be ready
        $this->info('Waiting for server to start...');
        $tries = 0;
        while ($tries < 10) {
            sleep(1);
            if ($this->checkHealth()) {
                $this->info('✓ Emotion server running on http://127.0.0.1:5000');
                return;
            }
            $tries++;
        }

        $this->warn('Server may still be loading (model download on first run).');
        $this->warn('Check logs: ' . $logPath);
    }

    private function stopServer(): int
    {
        if (PHP_OS_FAMILY === 'Windows') {
            exec('taskkill /F /IM python.exe 2>nul');
        } else {
            exec("pkill -f 'emotion_api.py'");
        }

        $this->info('Emotion server stopped.');
        return 0;
    }

    private function isRunning(): bool
    {
        return $this->checkHealth();
    }

    private function checkHealth(): bool
    {
        try {
            $response = \Illuminate\Support\Facades\Http::timeout(2)->get('http://127.0.0.1:7000/health');
            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }
}