#!/usr/bin/env php
<?php

require_once __DIR__ . '/../vendor/autoload.php';

use App\Config\Config;
use App\Config\Database;
use App\Services\QueueService;

// Load configuration
Config::load();

// Initialize database
Database::getInstance();

echo "AutoReview AI Queue Worker started...\n";
echo "Press Ctrl+C to stop\n\n";

$pollInterval = Config::get('queue.poll_interval', 5);
$processedCount = 0;

while (true) {
    try {
        $processed = QueueService::processNextJob();

        if ($processed) {
            $processedCount++;
            echo "[" . date('Y-m-d H:i:s') . "] Job processed (Total: $processedCount)\n";
        } else {
            // No jobs available, sleep
            sleep($pollInterval);
        }
    } catch (\Exception $e) {
        echo "[" . date('Y-m-d H:i:s') . "] ERROR: " . $e->getMessage() . "\n";
        sleep($pollInterval);
    }
}
