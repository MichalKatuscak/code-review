#!/usr/bin/env php
<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Config\Config;
use App\Config\Database;

echo "Initializing database...\n";

// Load configuration
Config::load();

// Initialize database (this will create schema automatically)
$db = Database::getInstance();

echo "Database initialized successfully!\n";
echo "Database location: " . Config::get('database.path') . "\n";
