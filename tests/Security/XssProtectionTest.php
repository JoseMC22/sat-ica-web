<?php

namespace Tests\Security;

use Tests\TestCase;
use App\Rules\SafeInput;
use Illuminate\Support\Facades\Validator;

class XssProtectionTest extends TestCase
{
    public function test_safe_input_rule_rejects_script_tags(): void
    {
        $rule = new SafeInput();
        
        $validator = Validator::make(
            ['content' => '<script>alert("xss")</script>'],
            ['content' => ['required', $rule]]
        );
        
        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('no permitido', $validator->errors()->first('content'));
    }

    public function test_safe_input_rule_rejects_javascript_protocol(): void
    {
        $rule = new SafeInput();
        
        $validator = Validator::make(
            ['content' => 'javascript:alert("xss")'],
            ['content' => ['required', $rule]]
        );
        
        $this->assertTrue($validator->fails());
    }

    public function test_safe_input_rule_rejects_event_handlers(): void
    {
        $rule = new SafeInput();
        
        $payloads = [
            'onclick="alert(1)"',
            'onload="alert(1)"',
            'onerror="alert(1)"',
            'onmouseover="alert(1)"',
        ];
        
        foreach ($payloads as $payload) {
            $validator = Validator::make(
                ['content' => $payload],
                ['content' => ['required', $rule]]
            );
            
            $this->assertTrue($validator->fails(), "Failed for payload: {$payload}");
        }
    }

    public function test_safe_input_rule_rejects_expression(): void
    {
        $rule = new SafeInput();
        
        $validator = Validator::make(
            ['content' => 'expression(alert(1))'],
            ['content' => ['required', $rule]]
        );
        
        $this->assertTrue($validator->fails());
    }

    public function test_safe_input_rule_rejects_vbscript(): void
    {
        $rule = new SafeInput();
        
        $validator = Validator::make(
            ['content' => 'vbscript:msgbox("xss")'],
            ['content' => ['required', $rule]]
        );
        
        $this->assertTrue($validator->fails());
    }

    public function test_safe_input_rule_rejects_data_uri_html(): void
    {
        $rule = new SafeInput();
        
        $validator = Validator::make(
            ['content' => 'data:text/html,<script>alert(1)</script>'],
            ['content' => ['required', $rule]]
        );
        
        $this->assertTrue($validator->fails());
    }

    public function test_safe_input_rule_allows_safe_html_when_enabled(): void
    {
        $rule = new SafeInput(allowHtml: true);
        
        $validator = Validator::make(
            ['content' => '<p>Safe content</p><b>Bold</b><a href="https://example.com">Link</a>'],
            ['content' => ['required', $rule]]
        );
        
        $this->assertTrue($validator->passes());
    }

    public function test_safe_input_rule_rejects_script_in_html_content(): void
    {
        // Design decision: suspected XSS input is REJECTED, not silently sanitized.
        $rule = new SafeInput(allowHtml: true);
        
        $validator = Validator::make(
            ['content' => '<p>Safe</p><script>alert(1)</script><b>Bold</b>'],
            ['content' => ['required', $rule]]
        );
        
        $this->assertTrue($validator->fails());
    }

    public function test_safe_input_rule_enforces_max_length(): void
    {
        $rule = new SafeInput(maxLength: 100);
        
        $validator = Validator::make(
            ['content' => str_repeat('a', 101)],
            ['content' => ['required', $rule]]
        );
        
        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('100 caracteres', $validator->errors()->first('content'));
    }

    public function test_form_request_validates_article_content(): void
    {
        $user = \App\Models\User::factory()->create();
        $user->assignRole('editor');
        
        $response = $this->actingAs($user)->post('/admin/articles', [
            'title' => 'Test Article',
            'slug' => 'test-article',
            'content' => '<script>alert("xss")</script>',
            'category_id' => 1,
            'status' => 'published',
        ]);
        
        // Should fail validation
        $this->assertEquals(422, $response->status());
    }

    public function test_form_request_allows_safe_html_in_article(): void
    {
        $category = \App\Models\Category::factory()->create();
        $user = \App\Models\User::factory()->create();
        $user->assignRole('editor');
        
        $response = $this->actingAs($user)->post('/admin/articles', [
            'title' => 'Test Article',
            'slug' => 'test-article-2',
            'content' => '<p>This is <strong>safe</strong> content with <a href="https://example.com">link</a>.</p>',
            'category_id' => $category->id,
            'status' => 'published',
        ]);
        
        // Should pass (or redirect on success)
        $this->assertNotEquals(422, $response->status());
    }
}