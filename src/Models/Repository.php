<?php

namespace App\Models;

class Repository extends Model
{
    protected static string $table = 'repositories';
    protected static array $fillable = [
        'user_id',
        'github_repo_id',
        'name',
        'full_name',
        'is_private',
        'is_active',
        'target_branches',
        'review_detail_level',
        'custom_instructions',
        'webhook_id'
    ];

    public function user(): ?User
    {
        return User::find($this->user_id);
    }

    public function pullRequests(): array
    {
        return PullRequest::where('repository_id', $this->id);
    }

    public function getTargetBranchesArray(): array
    {
        return array_map('trim', explode(',', $this->target_branches ?? 'main,master,develop'));
    }

    public function shouldReviewBranch(string $branch): bool
    {
        return in_array($branch, $this->getTargetBranchesArray());
    }
}
