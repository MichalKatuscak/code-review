<?php

namespace App\Models;

class PullRequest extends Model
{
    protected static string $table = 'pull_requests';
    protected static array $fillable = [
        'repository_id',
        'github_pr_id',
        'pr_number',
        'title',
        'author',
        'base_branch',
        'head_branch',
        'status'
    ];

    public function repository(): ?Repository
    {
        return Repository::find($this->repository_id);
    }

    public function reviews(): array
    {
        return Review::where('pull_request_id', $this->id);
    }

    public function latestReview(): ?Review
    {
        $reviews = $this->reviews();
        return !empty($reviews) ? end($reviews) : null;
    }

    public static function findByGithubPrId(int $repoId, int $githubPrId): ?self
    {
        $db = \App\Config\Database::getInstance();
        $stmt = $db->prepare(
            "SELECT * FROM " . self::$table . " WHERE repository_id = ? AND github_pr_id = ? LIMIT 1"
        );
        $stmt->execute([$repoId, $githubPrId]);
        $data = $stmt->fetch();

        return $data ? new self($data) : null;
    }
}
