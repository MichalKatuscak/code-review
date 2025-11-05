<?php

namespace App\Services;

use App\Config\Config;
use App\Config\Database;
use App\Models\User;

class AuthService
{
    /**
     * Get all HTTP headers (compatible with CLI and web server)
     */
    private static function getAllHeaders(): array
    {
        if (function_exists('getallheaders')) {
            return getallheaders();
        }

        // Fallback for CLI and environments without getallheaders()
        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (substr($name, 0, 5) === 'HTTP_') {
                $header = str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($name, 5)))));
                $headers[$header] = $value;
            }
        }
        return $headers;
    }

    public static function generateJWT(User $user): string
    {
        $header = base64_encode(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));

        $payload = base64_encode(json_encode([
            'user_id' => $user->id,
            'username' => $user->username,
            'exp' => time() + Config::get('session.lifetime', 7200)
        ]));

        $signature = hash_hmac(
            'sha256',
            "$header.$payload",
            Config::get('security.jwt_secret'),
            true
        );

        $signature = base64_encode($signature);

        return "$header.$payload.$signature";
    }

    public static function verifyJWT(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$header, $payload, $signature] = $parts;

        $validSignature = base64_encode(hash_hmac(
            'sha256',
            "$header.$payload",
            Config::get('security.jwt_secret'),
            true
        ));

        if ($signature !== $validSignature) {
            return null;
        }

        $payloadData = json_decode(base64_decode($payload), true);

        if (!$payloadData || $payloadData['exp'] < time()) {
            return null;
        }

        return $payloadData;
    }

    public static function createSession(User $user): string
    {
        $sessionId = bin2hex(random_bytes(32));
        $expiresAt = date('Y-m-d H:i:s', time() + Config::get('session.lifetime', 7200));

        $db = Database::getInstance();
        $stmt = $db->prepare(
            "INSERT INTO sessions (id, user_id, data, expires_at) VALUES (?, ?, ?, ?)"
        );

        $sessionData = json_encode([
            'user_id' => $user->id,
            'username' => $user->username,
            'created_at' => time()
        ]);

        $stmt->execute([$sessionId, $user->id, $sessionData, $expiresAt]);

        return $sessionId;
    }

    public static function getSession(string $sessionId): ?array
    {
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "SELECT * FROM sessions WHERE id = ? AND expires_at > datetime('now')"
        );
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch();

        if (!$session) {
            return null;
        }

        return json_decode($session['data'], true);
    }

    public static function deleteSession(string $sessionId): void
    {
        $db = Database::getInstance();
        $stmt = $db->prepare("DELETE FROM sessions WHERE id = ?");
        $stmt->execute([$sessionId]);
    }

    public static function cleanExpiredSessions(): void
    {
        $db = Database::getInstance();
        $db->exec("DELETE FROM sessions WHERE expires_at <= datetime('now')");
    }

    public static function getCurrentUser(): ?User
    {
        // Check JWT from Authorization header
        $headers = self::getAllHeaders();
        if (isset($headers['Authorization'])) {
            $token = str_replace('Bearer ', '', $headers['Authorization']);
            $payload = self::verifyJWT($token);

            if ($payload) {
                return User::find($payload['user_id']);
            }
        }

        // Check session cookie
        if (isset($_COOKIE['session_id'])) {
            $sessionData = self::getSession($_COOKIE['session_id']);

            if ($sessionData) {
                return User::find($sessionData['user_id']);
            }
        }

        return null;
    }
}
