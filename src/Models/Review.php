<?php

namespace App\Models;

class Review extends Model
{
    protected static string $table = 'reviews';
    protected static array $fillable = [
        'pull_request_id',
        'status',
        'claude_output',
        'error_message',
        'comments_count',
        'started_at',
        'completed_at'
    ];

    public function pullRequest(): ?PullRequest
    {
        return PullRequest::find($this->pull_request_id);
    }

    public function comments(): array
    {
        return ReviewComment::where('review_id', $this->id);
    }

    public function markAsStarted(): void
    {
        $this->status = 'in_progress';
        $this->started_at = date('Y-m-d H:i:s');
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
        $this->status = 'failed';
        $this->error_message = $errorMessage;
        $this->completed_at = date('Y-m-d H:i:s');
        $this->save();
    }
}
