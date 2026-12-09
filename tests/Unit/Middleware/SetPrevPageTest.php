<?php

namespace Tests\Unit\Middleware;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Route;
use InternetGuru\LaravelCommon\Http\Middleware\SetPrevPage;
use Tests\TestCase;

class SetPrevPageTest extends TestCase
{
    private function visit(string $uri, array $server = []): void
    {
        $request = Request::create($uri, 'GET', server: $server);
        $request->setRouteResolver(fn () => new Route('GET', $uri, fn () => null));

        (new SetPrevPage)->handle($request, fn ($_) => new Response());
    }

    public function test_tracks_navigated_pages()
    {
        $this->visit('/first', ['HTTP_SEC_FETCH_MODE' => 'navigate']);
        $this->visit('/second', ['HTTP_SEC_FETCH_MODE' => 'navigate']);

        $this->assertSame(url('/first'), session('prevPage'));
        $this->assertSame(url('/second'), session('currentPage'));
    }

    public function test_skips_a_background_fetch()
    {
        $this->visit('/first');
        $this->visit('/app/settings', ['HTTP_SEC_FETCH_MODE' => 'cors']);

        $this->assertSame(url('/first'), session('currentPage'));
    }

    public function test_skips_a_file_without_fetch_metadata()
    {
        $this->visit('/first');
        $this->visit('/manifest.webmanifest');

        $this->assertSame(url('/first'), session('currentPage'));
    }

    public function test_tracks_an_html_page()
    {
        $this->visit('/first');
        $this->visit('/about.html');

        $this->assertSame(url('/about.html'), session('currentPage'));
    }
}
