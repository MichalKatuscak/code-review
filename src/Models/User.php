<?php

namespace App\Models;

class User extends Model
{
    protected static string $table = 'users';
    protected static array $fillable = [
        'github_id',
        'username',
        'email',
        'avatar_url',
        'access_token'
    ];

    public function repositories(): array
    {
        return Repository::where('user_id', $this->id);
    }

    public static function findByGithubId(int $githubId): ?self
    {
        return self::findBy('github_id', $githubId);
    }

    public function getDecryptedAccessToken(): string
    {
        return Encryption::decrypt($this->access_token);
    }

    public function setAccessToken(string $token): void
    {
        $this->access_token = Encryption::encrypt($token);
    }
}

class Encryption
{
    public static function encrypt(string $data): string
    {
        $key = \App\Config\Config::get('security.encryption_key');
        if (empty($key)) {
            throw new \RuntimeException('Encryption key not configured');
        }

        $iv = openssl_random_pseudo_bytes(16);
        $encrypted = openssl_encrypt($data, 'aes-256-cbc', $key, 0, $iv);
        return base64_encode($iv . $encrypted);
    }

    public static function decrypt(string $data): string
    {
        $key = \App\Config\Config::get('security.encryption_key');
        if (empty($key)) {
            throw new \RuntimeException('Encryption key not configured');
        }

        $data = base64_decode($data);
        $iv = substr($data, 0, 16);
        $encrypted = substr($data, 16);
        return openssl_decrypt($encrypted, 'aes-256-cbc', $key, 0, $iv);
    }
}
