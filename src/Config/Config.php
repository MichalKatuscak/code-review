<?php

namespace App\Config;

class Config
{
    private static array $config = [];
    private static bool $loaded = false;

    public static function load(): void
    {
        if (self::$loaded) {
            return;
        }

        // Load .env file
        $envPath = __DIR__ . '/../../.env';
        if (file_exists($envPath)) {
            $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos(trim($line), '#') === 0) {
                    continue;
                }

                list($key, $value) = explode('=', $line, 2);
                $key = trim($key);
                $value = trim($value);

                // Remove quotes if present
                $value = trim($value, '"\'');

                putenv("$key=$value");
                $_ENV[$key] = $value;
            }
        }

        // Build config array
        self::$config = [
            'app' => [
                'name' => self::env('APP_NAME', 'AutoReview AI'),
                'env' => self::env('APP_ENV', 'development'),
                'url' => self::env('APP_URL', 'http://localhost:8000'),
                'debug' => self::env('APP_DEBUG', 'true') === 'true',
            ],
            'database' => [
                'path' => self::env('DB_PATH', __DIR__ . '/../../database/autoreview.db'),
            ],
            'github' => [
                'client_id' => self::env('GITHUB_CLIENT_ID'),
                'client_secret' => self::env('GITHUB_CLIENT_SECRET'),
                'redirect_uri' => self::env('GITHUB_REDIRECT_URI'),
                'webhook_secret' => self::env('GITHUB_WEBHOOK_SECRET'),
            ],
            'security' => [
                'jwt_secret' => self::env('JWT_SECRET'),
                'encryption_key' => self::env('ENCRYPTION_KEY'),
            ],
            'claude' => [
                'api_key' => self::env('CLAUDE_API_KEY'),
                'code_path' => self::env('CLAUDE_CODE_PATH', '/usr/local/bin/claude'),
            ],
            'queue' => [
                'driver' => self::env('QUEUE_DRIVER', 'sqlite'),
                'poll_interval' => (int)self::env('QUEUE_POLL_INTERVAL', '5'),
            ],
            'session' => [
                'lifetime' => (int)self::env('SESSION_LIFETIME', '7200'),
            ],
        ];

        self::$loaded = true;
    }

    public static function get(string $key, $default = null)
    {
        if (!self::$loaded) {
            self::load();
        }

        $keys = explode('.', $key);
        $value = self::$config;

        foreach ($keys as $k) {
            if (!isset($value[$k])) {
                return $default;
            }
            $value = $value[$k];
        }

        return $value;
    }

    public static function env(string $key, $default = null)
    {
        $value = getenv($key);
        return $value !== false ? $value : $default;
    }
}
