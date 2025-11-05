<?php

require_once __DIR__ . '/../vendor/autoload.php';

// Set test environment variables
putenv('APP_ENV=testing');
putenv('DB_PATH=:memory:');
putenv('APP_DEBUG=true');
putenv('JWT_SECRET=test_jwt_secret_key_for_testing_only');
putenv('ENCRYPTION_KEY=test_encryption_key_32_chars_');

// Load config
App\Config\Config::load();
