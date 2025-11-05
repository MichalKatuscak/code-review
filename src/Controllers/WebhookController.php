<?php

namespace App\Controllers;

use App\Models\Job;
use App\Services\GitHubService;
use App\Config\Database;

class WebhookController extends Controller
{
    public function github(): void
    {
        $payload = file_get_contents('php://input');
        $signature = $_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '';
        $event = $_SERVER['HTTP_X_GITHUB_EVENT'] ?? '';

        // Verify signature
        if (!GitHubService::verifyWebhookSignature($payload, $signature)) {
            $this->json(['error' => 'Invalid signature'], 401);
            return;
        }

        $data = json_decode($payload, true);

        if (!$data) {
            $this->json(['error' => 'Invalid payload'], 400);
            return;
        }

        // Log webhook
        $db = Database::getInstance();
        $stmt = $db->prepare(
            "INSERT INTO webhook_logs (event_type, payload, signature, processed) VALUES (?, ?, ?, 0)"
        );
        $stmt->execute([$event, $payload, $signature]);

        // Queue webhook processing job
        Job::createJob('webhook_event', [
            'event' => $event,
            'data' => $data
        ]);

        $this->json(['success' => true]);
    }
}
