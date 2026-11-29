<?php

namespace Tests\Security;

use Tests\TestCase;
use App\Models\Article;
use App\Models\User;
use OwenIt\Auditing\Models\Audit;

class AuditTrailTest extends TestCase
{
    public function test_article_creation_is_audited(): void
    {
        $user = User::factory()->create();
        $user->assignRole('editor');
        
        $this->actingAs($user);
        
        $article = Article::factory()->create([
            'title' => 'Test Article',
            'user_id' => $user->id,
        ]);
        
        $audit = Audit::where('auditable_type', Article::class)
            ->where('auditable_id', $article->id)
            ->where('event', 'created')
            ->first();
        
        $this->assertNotNull($audit);
        $this->assertEquals($user->id, $audit->user_id);
        $this->assertEquals('created', $audit->event);
        $this->assertArrayHasKey('title', $audit->new_values);
        $this->assertEquals('Test Article', $audit->new_values['title']);
    }

    public function test_article_update_is_audited(): void
    {
        $user = User::factory()->create();
        $user->assignRole('editor');
        
        $article = Article::factory()->create([
            'title' => 'Original Title',
            'user_id' => $user->id,
        ]);
        
        $this->actingAs($user);
        
        $article->update(['title' => 'Updated Title']);
        
        $audit = Audit::where('auditable_type', Article::class)
            ->where('auditable_id', $article->id)
            ->where('event', 'updated')
            ->first();
        
        $this->assertNotNull($audit);
        $this->assertEquals($user->id, $audit->user_id);
        $this->assertEquals('updated', $audit->event);
        $this->assertEquals('Original Title', $audit->old_values['title']);
        $this->assertEquals('Updated Title', $audit->new_values['title']);
    }

    public function test_article_deletion_is_audited(): void
    {
        $user = User::factory()->create();
        $user->assignRole('editor');
        
        $article = Article::factory()->create([
            'title' => 'To Delete',
            'user_id' => $user->id,
        ]);
        
        $this->actingAs($user);
        
        $article->delete();
        
        $audit = Audit::where('auditable_type', Article::class)
            ->where('auditable_id', $article->id)
            ->where('event', 'deleted')
            ->first();
        
        $this->assertNotNull($audit);
        $this->assertEquals($user->id, $audit->user_id);
        $this->assertEquals('deleted', $audit->event);
    }

    public function test_article_restoration_is_audited(): void
    {
        $user = User::factory()->create();
        $user->assignRole('editor');
        
        $article = Article::factory()->create([
            'title' => 'To Restore',
            'user_id' => $user->id,
        ]);
        
        $article->delete();
        
        $this->actingAs($user);
        
        $article->restore();
        
        $audit = Audit::where('auditable_type', Article::class)
            ->where('auditable_id', $article->id)
            ->where('event', 'restored')
            ->first();
        
        $this->assertNotNull($audit);
        $this->assertEquals('restored', $audit->event);
    }

    public function test_audit_excludes_sensitive_fields(): void
    {
        $user = User::factory()->create();
        $user->assignRole('admin');
        
        $this->actingAs($user);
        
        $user->update(['password' => 'newpassword123']);
        
        $audit = Audit::where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->where('event', 'updated')
            ->first();
        
        $this->assertNotNull($audit);
        $this->assertArrayNotHasKey('password', $audit->new_values);
        $this->assertArrayNotHasKey('remember_token', $audit->new_values);
        $this->assertArrayNotHasKey('two_factor_secret', $audit->new_values);
        $this->assertArrayNotHasKey('two_factor_recovery_codes', $audit->new_values);
    }

    public function test_audit_includes_content_hash_for_articles(): void
    {
        $user = User::factory()->create();
        $user->assignRole('editor');
        
        $article = Article::factory()->create([
            'content' => '<p>Original content</p>',
            'user_id' => $user->id,
        ]);
        
        $this->actingAs($user);
        
        $article->update(['content' => '<p>Modified content</p>']);
        
        $audit = Audit::where('auditable_type', Article::class)
            ->where('auditable_id', $article->id)
            ->where('event', 'updated')
            ->first();
        
        $this->assertNotNull($audit);
        $this->assertArrayHasKey('content_hash', $audit->new_values);
        $this->assertEquals(64, strlen($audit->new_values['content_hash'])); // SHA256 hex
    }

    public function test_audit_records_ip_and_user_agent(): void
    {
        $user = User::factory()->create();
        $user->assignRole('editor');
        
        $this->actingAs($user);
        
        // Simulate specific IP and User-Agent
        $response = $this->withHeaders([
            'X-Forwarded-For' => '192.0.2.1',
            'User-Agent' => 'TestAgent/1.0',
        ])->post('/admin/articles', [
            'title' => 'Audit Test',
            'slug' => 'audit-test',
            'content' => '<p>Content</p>',
            'category_id' => 1,
            'status' => 'published',
        ]);
        
        $audit = Audit::where('auditable_type', Article::class)
            ->where('event', 'created')
            ->latest()
            ->first();
        
        $this->assertNotNull($audit);
        $this->assertEquals('192.0.2.1', $audit->ip_address);
        $this->assertEquals('TestAgent/1.0', $audit->user_agent);
    }

    public function test_audit_immutable_cannot_be_modified(): void
    {
        $user = User::factory()->create();
        $user->assignRole('editor');
        
        $article = Article::factory()->create(['user_id' => $user->id]);
        
        $audit = Audit::where('auditable_type', Article::class)
            ->where('auditable_id', $article->id)
            ->where('event', 'created')
            ->first();
        
        $originalEvent = $audit->event;
        
        // Attempt to modify audit (should not be possible through normal means)
        $audit->event = 'modified';
        $audit->save();
        
        // Reload and verify
        $audit->refresh();
        $this->assertEquals($originalEvent, $audit->event);
    }
}