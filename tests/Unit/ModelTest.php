<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Config\Database;
use App\Models\User;
use App\Models\Repository;

class ModelTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Initialize in-memory database
        Database::getInstance();
    }

    public function testUserCanBeCreated(): void
    {
        $user = new User([
            'github_id' => 12345,
            'username' => 'testuser',
            'email' => 'test@example.com'
        ]);

        $user->setAccessToken('test_token');
        $this->assertTrue($user->save());
        $this->assertNotNull($user->id);
    }

    public function testUserCanBeFound(): void
    {
        $user = new User([
            'github_id' => 67890,
            'username' => 'finduser',
            'email' => 'find@example.com'
        ]);
        $user->setAccessToken('token');
        $user->save();

        $found = User::find($user->id);
        $this->assertNotNull($found);
        $this->assertEquals('finduser', $found->username);
    }

    public function testUserCanBeFoundByGithubId(): void
    {
        $user = new User([
            'github_id' => 99999,
            'username' => 'githubuser',
            'email' => 'github@example.com'
        ]);
        $user->setAccessToken('token');
        $user->save();

        $found = User::findByGithubId(99999);
        $this->assertNotNull($found);
        $this->assertEquals('githubuser', $found->username);
    }

    public function testRepositoryRelationship(): void
    {
        $user = new User([
            'github_id' => 11111,
            'username' => 'repouser',
            'email' => 'repo@example.com'
        ]);
        $user->setAccessToken('token');
        $user->save();

        $repo = new Repository([
            'user_id' => $user->id,
            'github_repo_id' => 22222,
            'name' => 'test-repo',
            'full_name' => 'repouser/test-repo',
            'is_private' => false,
            'is_active' => true
        ]);
        $repo->save();

        $repositories = $user->repositories();
        $this->assertCount(1, $repositories);
        $this->assertEquals('test-repo', $repositories[0]->name);
    }

    public function testEncryptionDecryption(): void
    {
        $user = new User([
            'github_id' => 33333,
            'username' => 'encuser',
            'email' => 'enc@example.com'
        ]);

        $originalToken = 'my_secret_token_12345';
        $user->setAccessToken($originalToken);
        $user->save();

        // Token should be encrypted in database
        $this->assertNotEquals($originalToken, $user->access_token);

        // But should decrypt correctly
        $decrypted = $user->getDecryptedAccessToken();
        $this->assertEquals($originalToken, $decrypted);
    }
}
