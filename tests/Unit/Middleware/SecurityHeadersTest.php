<?php

namespace Tests\Unit\Middleware;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use InternetGuru\LaravelCommon\Http\Middleware\SecurityHeaders;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    private SecurityHeaders $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->middleware = new SecurityHeaders;
        config(['ig-common.security_headers' => [
            'x_content_type_options' => 'nosniff',
            'x_frame_options' => 'SAMEORIGIN',
            'referrer_policy' => 'strict-origin-when-cross-origin',
            'permissions_policy' => 'camera=(), microphone=(), geolocation=()',
            'hsts' => 'max-age=31536000',
        ]]);
    }

    private function pass(Request $request): Response
    {
        return $this->middleware->handle($request, fn ($_) => new Response('ok'));
    }

    public function test_sets_the_configured_headers()
    {
        $response = $this->pass(Request::create('/'));

        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
        $this->assertSame('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));
        $this->assertSame('camera=(), microphone=(), geolocation=()', $response->headers->get('Permissions-Policy'));
    }

    public function test_a_header_set_to_null_is_not_sent()
    {
        config(['ig-common.security_headers.x_frame_options' => null]);

        $response = $this->pass(Request::create('/'));

        $this->assertFalse($response->headers->has('X-Frame-Options'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    public function test_does_not_override_a_header_the_response_already_set()
    {
        $response = $this->middleware->handle(Request::create('/'), function () {
            $response = new Response('ok');
            $response->headers->set('X-Frame-Options', 'DENY');

            return $response;
        });

        $this->assertSame('DENY', $response->headers->get('X-Frame-Options'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
    }

    public function test_a_non_string_config_value_is_ignored()
    {
        config(['ig-common.security_headers.x_frame_options' => true]);

        $this->assertFalse($this->pass(Request::create('/'))->headers->has('X-Frame-Options'));
    }

    public function test_hsts_is_sent_only_over_https()
    {
        $this->assertFalse($this->pass(Request::create('http://localhost/'))->headers->has('Strict-Transport-Security'));
        $this->assertSame(
            'max-age=31536000',
            $this->pass(Request::create('https://localhost/'))->headers->get('Strict-Transport-Security')
        );
    }
}
