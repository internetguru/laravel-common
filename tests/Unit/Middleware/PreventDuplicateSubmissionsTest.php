<?php

namespace Tests\Unit\Middleware;

use Illuminate\Foundation\Auth\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use InternetGuru\LaravelCommon\Http\Middleware\PreventDuplicateSubmissions;
use Tests\TestCase;

class PreventDuplicateSubmissionsTest extends TestCase
{
    private PreventDuplicateSubmissions $middleware;

    protected function setUp(): void
    {
        parent::setUp();
        $this->middleware = new PreventDuplicateSubmissions;
        Cache::flush();
    }

    private function next(): \Closure
    {
        return fn () => response('OK');
    }

    /**
     * Bind the request into the container, mirroring what the HTTP kernel does
     * before running middleware — `Livewire::isLivewireRequest()` resolves the
     * request via the `request()` helper, not the $request handed to handle().
     */
    private function handle(Request $request, ?\Closure $next = null)
    {
        $this->app->instance('request', $request);

        return $this->middleware->handle($request, $next ?? $this->next());
    }

    public function test_lets_a_failed_submission_be_sent_again_at_once()
    {
        $request = Request::create('/contact', 'POST', ['name' => 'Jane']);

        $this->handle($request, fn () => response('Server Error', 500));
        $this->travel(5)->seconds();

        $this->assertEquals('OK', $this->handle($request)->getContent());
    }

    public function test_lets_a_submission_refused_by_validation_be_sent_again_at_once()
    {
        $request = Request::create('/contact', 'POST', ['name' => 'Jane']);

        $this->handle($request, fn () => back()->withErrors(['name' => 'Taken']));
        $this->travel(5)->seconds();

        $this->assertEquals('OK', $this->handle($request)->getContent());
    }

    public function test_still_refuses_a_repeat_after_a_redirect_without_errors()
    {
        $request = Request::create('/contact', 'POST', ['name' => 'Jane']);

        $this->handle($request, fn () => back()->with('success', 'Sent'));
        $this->travel(5)->seconds();

        $this->assertTrue($this->handle($request)->isRedirect());
    }

    public function test_blocks_an_identical_repeat_post_within_the_ttl()
    {
        $request = Request::create('/contact', 'POST', ['name' => 'Jane']);

        $first = $this->handle($request);
        $this->travel(5)->seconds();
        $second = $this->handle($request);

        $this->assertEquals('OK', $first->getContent());
        $this->assertTrue($second->isRedirect());
        $this->assertArrayHasKey('error', $second->getSession()->get('errors')->getBag('default')->toArray());
    }

    public function test_drops_a_double_click_without_an_error()
    {
        $request = Request::create('/contact', 'POST', ['name' => 'Jane']);

        $this->handle($request);
        $second = $this->handle($request);

        $this->assertTrue($second->isRedirect());
        $this->assertNull($second->getSession()->get('errors'));
    }

    public function test_lets_someone_signed_in_repeat_a_submission_sooner_than_a_guest()
    {
        $request = Request::create('/contact', 'POST', ['name' => 'Jane']);
        $this->be(new class extends User {});

        $this->handle($request);
        $this->travel(10)->seconds();

        // Past the five seconds someone signed in gets, well inside the thirty a guest gets.
        $this->assertEquals('OK', $this->handle($request)->getContent());
    }

    public function test_lets_two_people_behind_one_address_send_the_same_form()
    {
        $request = Request::create('/contact', 'POST', ['name' => 'Jane']);

        $this->be($this->userWithId(1));
        $this->handle($request);
        $this->be($this->userWithId(2));

        $this->assertEquals('OK', $this->handle($request)->getContent());
    }

    private function userWithId(int $id): User
    {
        $user = new class extends User {};
        $user->id = $id;

        return $user;
    }

    public function test_never_blocks_livewire_requests_even_with_an_identical_payload()
    {
        $plain = Request::create('/contact', 'POST', ['name' => 'Jane']);
        $this->handle($plain);

        // A Livewire update POST hashes to the same cache key (same ip/path/payload),
        // but must never be blocked: Livewire issues its own debounced requests to a
        // versioned `/livewire-{hash}/update` path, which a literal `livewire/update`
        // substring check (the old guard condition) no longer matches in Livewire 4.
        $livewire = Request::create('/contact', 'POST', ['name' => 'Jane']);
        $livewire->headers->set('X-Livewire', 'true');

        $first = $this->handle($livewire);
        $second = $this->handle($livewire);

        $this->assertEquals('OK', $first->getContent());
        $this->assertEquals('OK', $second->getContent());
    }
}
