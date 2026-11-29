<?php

namespace Tests\Security;

use Tests\TestCase;
use App\Models\Article;
use App\Models\User;

class SqlInjectionTest extends TestCase
{
    public function test_search_prevents_sql_injection(): void
    {
        $user = User::factory()->create();
        $user->assignRole('editor');
        
        Article::factory()->count(5)->create(['user_id' => $user->id]);
        
        $this->actingAs($user);
        
        // SQL injection payloads
        $payloads = [
            "' OR '1'='1",
            "'; DROP TABLE articles; --",
            "' UNION SELECT * FROM users --",
            "1' OR '1'='1' --",
            "admin'--",
            "' OR 1=1#",
            "' OR 1=1/*",
        ];
        
        foreach ($payloads as $payload) {
            $response = $this->get('/admin/articles', ['search' => $payload]);
            
            // Should not crash or return all records
            $this->assertEquals(200, $response->status());
            
            // Verify no SQL error in response
            $this->assertStringNotContainsString('SQLSTATE', $response->getContent());
            $this->assertStringNotContainsString('syntax error', $response->getContent());
        }
    }

    public function test_eloquent_query_builder_prevents_injection(): void
    {
        $user = User::factory()->create();
        $user->assignRole('editor');
        
        Article::factory()->create([
            'title' => "Test' OR '1'='1",
            'user_id' => $user->id,
        ]);
        
        $this->actingAs($user);
        
        // Search for the literal title
        $response = $this->get('/admin/articles', ['search' => "Test' OR '1'='1"]);
        
        $this->assertEquals(200, $response->status());
        
        // Should find the article with that exact title
        $content = $response->getContent();
        $this->assertStringContainsString("Test' OR '1'='1", $content);
    }

    public function test_raw_queries_use_parameter_binding(): void
    {
        // This test verifies that any raw queries in the codebase use bindings
        // We'll check by looking for DB::raw usage patterns
        
        $files = [
            app_path('Models/Article.php'),
            app_path('Services/'),
            app_path('Http/Controllers/'),
        ];
        
        foreach ($files as $path) {
            if (is_file($path)) {
                $content = file_get_contents($path);
                $this->assertStringNotContainsString('DB::raw("', $content, "Found raw query without bindings in $path");
                $this->assertStringNotContainsString('DB::raw(\'', $content, "Found raw query without bindings in $path");
            } elseif (is_dir($path)) {
                $this->scanDirectoryForRawQueries($path);
            }
        }
    }
    
    private function scanDirectoryForRawQueries(string $dir): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $content = file_get_contents($file->getPathname());
                
                // Check for unsafe patterns
                $unsafePatterns = [
                    '/DB::raw\([\'"]([^\'"]*\$[^\'"]*)/',
                    '/whereRaw\([\'"]([^\'"]*\$[^\'"]*)/',
                    '/selectRaw\([\'"]([^\'"]*\$[^\'"]*)/',
                ];
                
                foreach ($unsafePatterns as $pattern) {
                    if (preg_match($pattern, $content)) {
                        $this->fail("Potential SQL injection in {$file->getPathname()}");
                    }
                }
            }
        }
    }

    public function test_model_attributes_escaped(): void
    {
        $user = User::factory()->create();
        $user->assignRole('editor');
        
        $maliciousTitle = "<script>alert('xss')</script>' OR '1'='1";
        
        $this->actingAs($user);
        
        $response = $this->post('/admin/articles', [
            'title' => $maliciousTitle,
            'slug' => 'sql-injection-test',
            'content' => '<p>Content</p>',
            'category_id' => 1,
            'status' => 'published',
        ]);
        
        // Should be validated/sanitized
        $this->assertNotEquals(500, $response->status());
        
        // If created, verify it's stored safely
        $article = Article::where('slug', 'sql-injection-test')->first();
        if ($article) {
            $this->assertStringNotContainsString('<script>', $article->title);
        }
    }

    public function test_pagination_parameters_validated(): void
    {
        $user = User::factory()->create();
        $user->assignRole('editor');
        
        $this->actingAs($user);
        
        // Try SQL injection in pagination
        $response = $this->get('/admin/articles', [
            'page' => "1 UNION SELECT password FROM users",
            'per_page' => "10; DROP TABLE users--",
        ]);
        
        // Should handle gracefully
        $this->assertEquals(200, $response->status());
    }

    public function test_sort_parameters_validated(): void
    {
        $user = User::factory()->create();
        $user->assignRole('editor');
        
        $this->actingAs($user);
        
        // Try SQL injection in sort
        $response = $this->get('/admin/articles', [
            'sort' => 'title; DROP TABLE articles--',
            'direction' => 'ASC; DELETE FROM users--',
        ]);
        
        $this->assertEquals(200, $response->status());
    }
}