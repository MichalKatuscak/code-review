<?php

namespace App\Models;

class Job extends Model
{
    protected static string $table = 'jobs';
    protected static array $fillable = [
        'type',
        'payload',
        'status',
        'attempts',
        'max_attempts',
        'error_message',
        'scheduled_at',
        'started_at',
        'completed_at'
    ];

    public function getPayloadData(): array
    {
        return json_decode($this->payload, true) ?? [];
    }

    public function setPayloadData(array $data): void
    {
        $this->payload = json_encode($data);
    }

    public static function createJob(string $type, array $payload, int $maxAttempts = 3): self
    {
        $job = new self([
            'type' => $type,
            'payload' => json_encode($payload),
            'status' => 'pending',
            'attempts' => 0,
            'max_attempts' => $maxAttempts,
            'scheduled_at' => date('Y-m-d H:i:s')
        ]);
        $job->save();
        return $job;
    }

    public static function getNextPendingJob(): ?self
    {
        $db = \App\Config\Database::getInstance();
        $stmt = $db->query(
            "SELECT * FROM " . self::$table . "
            WHERE status = 'pending'
            AND scheduled_at <= datetime('now')
            ORDER BY scheduled_at ASC
            LIMIT 1"
        );
        $data = $stmt->fetch();

        return $data ? new self($data) : null;
    }

    public function markAsProcessing(): void
    {
        $this->status = 'processing';
        $this->started_at = date('Y-m-d H:i:s');
        $this->attempts++;
        $this->save();
    }

    public function markAsCompleted(): void
    {
        $this->status = 'completed';
        $this->completed_at = date('Y-m-d H:i:s');
        $this->save();
    }

    public function markAsFailed(string $errorMessage): void
    {
        $this->error_message = $errorMessage;

        if ($this->attempts >= $this->max_attempts) {
            $this->status = 'failed';
            $this->completed_at = date('Y-m-d H:i:s');
        } else {
            $this->status = 'pending';
        }

        $this->save();
    }
}
