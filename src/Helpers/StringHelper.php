<?php

namespace App\Helpers;

class StringHelper
{
    /**
     * Truncate a string to a given length
     */
    public static function truncate(string $text, int $length = 100, string $suffix = '...'): string
    {
        if (strlen($text) <= $length) {
            return $text;
        }
        
        return substr($text, 0, $length - strlen($suffix)) . $suffix;
    }
    
    /**
     * Convert string to slug
     */
    public static function slug(string $text): string
    {
        $text = strtolower($text);
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        return trim($text, '-');
    }
    
    /**
     * Generate random string
     */
    public static function random(int $length = 32): string
    {
        return bin2hex(random_bytes($length / 2));
    }
}
