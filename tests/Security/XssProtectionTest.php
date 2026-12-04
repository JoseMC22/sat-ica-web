<?php

declare(strict_types=1);

namespace Tests\Security;

use App\Models\Category;
use App\Models\User;
use App\Rules\SafeInput;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

/**
 * @internal
 *
 * @small
 */
class XssProtectionTest extends TestCase
{
    public function testSafeInputRuleRejectsScriptTags(): void
    {
        $rule = new SafeInput;

        $validator = Validator::make(
            ['content' => '<script>alert("xss")</script>'],
            ['content' => ['required', $rule]],
        );

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('no permitido', $validator->errors()->first('content'));
    }

    public function testSafeInputRuleRejectsJavascriptProtocol(): void
    {
        $rule = new SafeInput;

        $validator = Validator::make(
            ['content' => 'javascript:alert("xss")'],
            ['content' => ['required', $rule]],
        );

        $this->assertTrue($validator->fails());
    }

    public function testSafeInputRuleRejectsEventHandlers(): void
    {
        $rule = new SafeInput;

        $payloads = [
            'onclick="alert(1)"',
            'onload="alert(1)"',
            'onerror="alert(1)"',
            'onmouseover="alert(1)"',
        ];

        foreach ($payloads as $payload) {
            $validator = Validator::make(
                ['content' => $payload],
                ['content' => ['required', $rule]],
            );

            $this->assertTrue($validator->fails(), "Failed for payload: {$payload}");
        }
    }

    public function testSafeInputRuleRejectsExpression(): void
    {
        $rule = new SafeInput;

        $validator = Validator::make(
            ['content' => 'expression(alert(1))'],
            ['content' => ['required', $rule]],
        );

        $this->assertTrue($validator->fails());
    }

    public function testSafeInputRuleRejectsVbscript(): void
    {
        $rule = new SafeInput;

        $validator = Validator::make(
            ['content' => 'vbscript:msgbox("xss")'],
            ['content' => ['required', $rule]],
        );

        $this->assertTrue($validator->fails());
    }

    public function testSafeInputRuleRejectsDataUriHtml(): void
    {
        $rule = new SafeInput;

        $validator = Validator::make(
            ['content' => 'data:text/html,<script>alert(1)</script>'],
            ['content' => ['required', $rule]],
        );

        $this->assertTrue($validator->fails());
    }

    public function testSafeInputRuleAllowsSafeHtmlWhenEnabled(): void
    {
        $rule = new SafeInput(allowHtml: true);

        $validator = Validator::make(
            ['content' => '<p>Safe content</p><b>Bold</b><a href="https://example.com">Link</a>'],
            ['content' => ['required', $rule]],
        );

        $this->assertTrue($validator->passes());
    }

    public function testSafeInputRuleRejectsScriptInHtmlContent(): void
    {
        // Design decision: suspected XSS input is REJECTED, not silently sanitized.
        $rule = new SafeInput(allowHtml: true);

        $validator = Validator::make(
            ['content' => '<p>Safe</p><script>alert(1)</script><b>Bold</b>'],
            ['content' => ['required', $rule]],
        );

        $this->assertTrue($validator->fails());
    }

    public function testSafeInputRuleEnforcesMaxLength(): void
    {
        $rule = new SafeInput(maxLength: 100);

        $validator = Validator::make(
            ['content' => \str_repeat('a', 101)],
            ['content' => ['required', $rule]],
        );

        $this->assertTrue($validator->fails());
        $this->assertStringContainsString('100 caracteres', $validator->errors()->first('content'));
    }

    public function testFormRequestValidatesArticleContent(): void
    {
        $user = User::factory()->create();
        $user->assignRole('editor');

        $response = $this->actingAs($user)->post('/admin/articles', [
            'title'       => 'Test Article',
            'slug'        => 'test-article',
            'content'     => '<script>alert("xss")</script>',
            'category_id' => 1,
            'status'      => 'published',
        ]);

        // Should fail validation: the page form redirects back with the error.
        $response->assertRedirect()->assertSessionHasErrors(['content']);
        $this->assertDatabaseMissing('articles', ['slug' => 'test-article']);
    }

    public function testFormRequestAllowsSafeHtmlInArticle(): void
    {
        $category = Category::factory()->create();
        $user     = User::factory()->create();
        $user->assignRole('editor');

        $response = $this->actingAs($user)->post('/admin/articles', [
            'title'       => 'Test Article',
            'slug'        => 'test-article-2',
            'content'     => '<p>This is <strong>safe</strong> content with <a href="https://example.com">link</a>.</p>',
            'category_id' => $category->id,
            'status'      => 'published',
        ]);

        // Should pass (or redirect on success)
        $this->assertNotEquals(422, $response->status());
    }
}
