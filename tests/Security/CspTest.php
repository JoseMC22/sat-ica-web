<?php

namespace Tests\Security;

use Tests\TestCase;

class CspTest extends TestCase
{
    public function test_csp_header_present_on_response(): void
    {
        $response = $this->get('/');
        
        $this->assertNotNull($response->headers->get('Content-Security-Policy'));
    }

    public function test_csp_contains_default_src_self(): void
    {
        $response = $this->get('/');
        $csp = $response->headers->get('Content-Security-Policy');
        
        $this->assertStringContainsString("default-src 'self'", $csp);
    }

    public function test_csp_contains_script_src_with_nonce(): void
    {
        $response = $this->get('/');
        $csp = $response->headers->get('Content-Security-Policy');
        
        // Should contain nonce pattern
        $this->assertMatchesRegularExpression("/script-src.*'nonce-[A-Za-z0-9+\/=]+'/", $csp);
    }

    public function test_csp_contains_style_src_with_nonce(): void
    {
        $response = $this->get('/');
        $csp = $response->headers->get('Content-Security-Policy');
        
        $this->assertMatchesRegularExpression("/style-src.*'nonce-[A-Za-z0-9+\/=]+'/", $csp);
    }

    public function test_csp_frame_ancestors_deny(): void
    {
        $response = $this->get('/');
        $csp = $response->headers->get('Content-Security-Policy');
        
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
    }

    public function test_csp_base_uri_self(): void
    {
        $response = $this->get('/');
        $csp = $response->headers->get('Content-Security-Policy');
        
        $this->assertStringContainsString("base-uri 'self'", $csp);
    }

    public function test_csp_form_action_self(): void
    {
        $response = $this->get('/');
        $csp = $response->headers->get('Content-Security-Policy');
        
        $this->assertStringContainsString("form-action 'self'", $csp);
    }

    public function test_csp_object_src_none(): void
    {
        $response = $this->get('/');
        $csp = $response->headers->get('Content-Security-Policy');
        
        $this->assertStringContainsString("object-src 'none'", $csp);
    }

    public function test_csp_report_only_header_present(): void
    {
        config(['app.csp_report_only' => true]);
        
        $response = $this->get('/');
        
        $this->assertNotNull($response->headers->get('Content-Security-Policy-Report-Only'));
    }

    public function test_csp_report_uri_configured(): void
    {
        config(['app.csp_report_only' => true]);
        
        $response = $this->get('/');
        $reportOnly = $response->headers->get('Content-Security-Policy-Report-Only');
        
        $this->assertStringContainsString('report-uri /csp-report', $reportOnly);
    }
}