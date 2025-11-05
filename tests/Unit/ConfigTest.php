<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Config\Config;

class ConfigTest extends TestCase
{
    public function testConfigCanBeLoaded(): void
    {
        Config::load();
        $this->assertNotNull(Config::get('app.name'));
    }

    public function testConfigGetReturnsDefaultWhenKeyNotFound(): void
    {
        $value = Config::get('nonexistent.key', 'default_value');
        $this->assertEquals('default_value', $value);
    }

    public function testConfigCanReadEnvironmentVariables(): void
    {
        $env = Config::get('app.env');
        $this->assertNotNull($env);
    }
}
