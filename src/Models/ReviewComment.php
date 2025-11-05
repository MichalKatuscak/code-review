<?php

namespace App\Models;

class ReviewComment extends Model
{
    protected static string $table = 'review_comments';
    protected static array $fillable = [
        'review_id',
        'file_path',
        'line_number',
        'comment',
        'severity',
        'posted_to_github',
        'github_comment_id'
    ];

    public function review(): ?Review
    {
        return Review::find($this->review_id);
    }

    public function markAsPosted(int $githubCommentId): void
    {
        $this->posted_to_github = 1;
        $this->github_comment_id = $githubCommentId;
        $this->save();
    }
}
