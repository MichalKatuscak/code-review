<?php

namespace App\Services;

use App\Config\Config;
use App\Models\Repository;
use App\Models\Review;
use App\Models\ReviewComment;

class ClaudeService
{
    private string $claudeCodePath;
    private string $workDir;

    public function __construct()
    {
        $this->claudeCodePath = Config::get('claude.code_path', 'claude');
        $this->workDir = sys_get_temp_dir() . '/autoreview-' . uniqid();
    }

    public function reviewPullRequest(Repository $repo, array $prData, string $diff, Review $review): array
    {
        try {
            // Create temporary working directory
            if (!is_dir($this->workDir)) {
                mkdir($this->workDir, 0755, true);
            }

            // Write diff to file
            $diffFile = $this->workDir . '/pr.diff';
            file_put_contents($diffFile, $diff);

            // Build prompt for Claude
            $prompt = $this->buildReviewPrompt($repo, $prData, $diffFile);

            // Execute Claude Code
            $output = $this->executeClaudeCode($prompt);

            // Parse Claude's response and extract comments
            $comments = $this->parseClaudeOutput($output, $diff);

            // Save comments to database
            foreach ($comments as $comment) {
                $reviewComment = new ReviewComment([
                    'review_id' => $review->id,
                    'file_path' => $comment['file_path'],
                    'line_number' => $comment['line_number'],
                    'comment' => $comment['comment'],
                    'severity' => $comment['severity']
                ]);
                $reviewComment->save();
            }

            // Cleanup
            $this->cleanup();

            return $comments;
        } catch (\Exception $e) {
            $this->cleanup();
            throw $e;
        }
    }

    private function buildReviewPrompt(Repository $repo, array $prData, string $diffFile): string
    {
        $detailLevel = $repo->review_detail_level ?? 'medium';
        $customInstructions = $repo->custom_instructions ?? '';

        // Read the actual diff content
        $diffContent = file_get_contents($diffFile);
        if ($diffContent === false) {
            throw new \RuntimeException("Failed to read diff file: $diffFile");
        }

        $prompt = <<<PROMPT
You are a code reviewer. Please review the following pull request:

Title: {$prData['title']}
Author: {$prData['user']['login']}
Base Branch: {$prData['base']['ref']}
Head Branch: {$prData['head']['ref']}

Review Detail Level: $detailLevel

Please analyze the code changes and provide feedback on:
- Code quality and best practices
- Potential bugs or issues
- Security vulnerabilities
- Performance concerns
- Readability and maintainability

PROMPT;

        if ($detailLevel === 'high') {
            $prompt .= "\nProvide detailed analysis with specific examples and suggestions for improvement.\n";
        } elseif ($detailLevel === 'low') {
            $prompt .= "\nFocus only on critical issues and major bugs.\n";
        }

        if ($customInstructions) {
            $prompt .= "\nAdditional Instructions:\n$customInstructions\n";
        }

        $prompt .= <<<DIFF

Here is the diff to review:

```diff
$diffContent
```

DIFF;

        $prompt .= <<<FORMAT

IMPORTANT: Respond with ONLY a valid JSON object, no additional text before or after. Use this exact structure:
{
  "summary": "Overall assessment of the pull request",
  "comments": [
    {
      "file_path": "path/to/file.php",
      "line_number": 42,
      "severity": "error|warning|info",
      "comment": "Detailed comment about the issue"
    }
  ]
}

If there are no issues, return an empty comments array.
FORMAT;

        return $prompt;
    }

    private function executeClaudeCode(string $prompt): string
    {
        // Use Claude Code CLI instead of API
        // This supports users with Claude subscription but no API key

        $claudePath = $this->claudeCodePath;

        // Check if claude command exists
        exec("which $claudePath 2>/dev/null", $output, $returnCode);

        if ($returnCode !== 0) {
            // Fallback: try using API if configured
            return $this->executeClaudeAPI($prompt);
        }

        // Write prompt to temporary file
        $promptFile = $this->workDir . '/prompt.txt';
        file_put_contents($promptFile, $prompt);

        // Execute Claude Code CLI
        // Note: This assumes a CLI tool that reads from file or stdin
        $command = sprintf(
            '%s %s 2>&1',
            escapeshellcmd($claudePath),
            escapeshellarg($promptFile)
        );

        exec($command, $output, $returnCode);

        if ($returnCode !== 0) {
            $error = implode("\n", $output);
            throw new \RuntimeException("Claude Code CLI failed: $error");
        }

        $result = implode("\n", $output);

        // Log for debugging
        error_log("Claude Code output: " . substr($result, 0, 200));

        return $result;
    }

    /**
     * Fallback to Claude API if CLI not available
     */
    private function executeClaudeAPI(string $prompt): string
    {
        $apiKey = Config::get('claude.api_key');

        if (empty($apiKey) || $apiKey === 'test_api_key') {
            throw new \RuntimeException(
                'Neither Claude Code CLI nor API key is configured. ' .
                'Please either:\n' .
                '1. Install Claude Code CLI and set CLAUDE_CODE_PATH in .env\n' .
                '2. Get Claude API key from console.anthropic.com and set CLAUDE_API_KEY'
            );
        }

        $ch = curl_init('https://api.anthropic.com/v1/messages');
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'x-api-key: ' . $apiKey,
            'anthropic-version: 2023-06-01'
        ]);

        $payload = json_encode([
            'model' => 'claude-3-5-sonnet-20241022',
            'max_tokens' => 4096,
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ]
        ]);

        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            throw new \RuntimeException("Claude API request failed with code $httpCode: $response");
        }

        $data = json_decode($response, true);
        return $data['content'][0]['text'] ?? '';
    }

    private function parseClaudeOutput(string $output, string $diff): array
    {
        // Try to extract JSON from the output
        if (preg_match('/\{[\s\S]*"comments"[\s\S]*\}/i', $output, $matches)) {
            $json = json_decode($matches[0], true);

            if ($json && isset($json['comments'])) {
                return $json['comments'];
            }
        }

        // Fallback: parse as simple text
        $lines = explode("\n", $output);
        $comments = [];
        $currentFile = '';

        foreach ($lines as $line) {
            // Try to detect file mentions
            if (preg_match('/^[\+\-]{3}\s+[ab]\/(.+)/', $line, $match)) {
                $currentFile = $match[1];
            }

            // Try to detect line numbers
            if (preg_match('/line\s+(\d+)/i', $line, $match)) {
                $lineNumber = (int)$match[1];

                $comments[] = [
                    'file_path' => $currentFile ?: 'unknown',
                    'line_number' => $lineNumber,
                    'severity' => $this->detectSeverity($line),
                    'comment' => trim($line)
                ];
            }
        }

        // If no structured comments found, create a general comment
        if (empty($comments)) {
            $comments[] = [
                'file_path' => 'general',
                'line_number' => null,
                'severity' => 'info',
                'comment' => substr($output, 0, 500)
            ];
        }

        return $comments;
    }

    private function detectSeverity(string $text): string
    {
        $text = strtolower($text);

        if (preg_match('/\b(critical|error|bug|vulnerability|security)\b/', $text)) {
            return 'error';
        }

        if (preg_match('/\b(warning|concern|issue|problem)\b/', $text)) {
            return 'warning';
        }

        return 'info';
    }

    private function cleanup(): void
    {
        if (is_dir($this->workDir)) {
            $this->removeDirectory($this->workDir);
        }
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), ['.', '..']);

        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }

        rmdir($dir);
    }
}
