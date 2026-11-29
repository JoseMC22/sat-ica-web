<?php

declare(strict_types=1);

namespace Tests\Security;

use Tests\TestCase;

/**
 * @internal
 *
 * @small
 */
class CspTest extends TestCase
{
    public function testCspHeaderPresentOnResponse(): void
    {
        $response = $this->get('/');

        $this->assertNotNull($response->headers->get('Content-Security-Policy'));
    }

    public function testCspContainsDefaultSrcSelf(): void
    {
        $response = $this->get('/');
        $csp      = $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("default-src 'self'", $csp);
    }

    public function testCspContainsScriptSrcWithNonce(): void
    {
        $response = $this->get('/');
        $csp      = $response->headers->get('Content-Security-Policy');

        // Should contain nonce pattern
        $this->assertMatchesRegularExpression("/script-src.*'nonce-[A-Za-z0-9+\/=]+'/", $csp);
    }

    public function testCspContainsStyleSrcWithNonce(): void
    {
        $response = $this->get('/');
        $csp      = $response->headers->get('Content-Security-Policy');

        $this->assertMatchesRegularExpression("/style-src.*'nonce-[A-Za-z0-9+\/=]+'/", $csp);
    }

    public function testCspFrameAncestorsDeny(): void
    {
        $response = $this->get('/');
        $csp      = $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
    }

    public function testCspBaseUriSelf(): void
    {
        $response = $this->get('/');
        $csp      = $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("base-uri 'self'", $csp);
    }

    public function testCspFormActionSelf(): void
    {
        $response = $this->get('/');
        $csp      = $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("form-action 'self'", $csp);
    }

    public function testCspObjectSrcNone(): void
    {
        $response = $this->get('/');
        $csp      = $response->headers->get('Content-Security-Policy');

        $this->assertStringContainsString("object-src 'none'", $csp);
    }

    public function testCspReportOnlyHeaderPresent(): void
    {
        \config(['app.csp_report_only' => true]);

        $response = $this->get('/');

        $this->assertNotNull($response->headers->get('Content-Security-Policy-Report-Only'));
    }

    public function testCspReportUriConfigured(): void
    {
        \config(['app.csp_report_only' => true]);

        $response   = $this->get('/');
        $reportOnly = $response->headers->get('Content-Security-Policy-Report-Only');

        $this->assertStringContainsString('report-uri /csp-report', $reportOnly);
    }
}
