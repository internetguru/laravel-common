<?php

namespace Tests\Unit\Support;

use Illuminate\Support\Facades\View;
use InternetGuru\LaravelCommon\Support\ShareMenu;
use Tests\TestCase;

class ShareMenuTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        View::addNamespace('stubs', __DIR__ . '/../../stubs/views');
    }

    protected function tearDown(): void
    {
        ShareMenu::flush();

        parent::tearDown();
    }

    public function test_shows_the_built_in_items_by_default()
    {
        $this->assertShown(['qr', 'copy', 'native', 'url']);
    }

    public function test_global_items_follow_the_built_in_ones_and_page_items_come_last()
    {
        ShareMenu::register('newsletter', 'stubs::share-item');

        $this->assertShown(['qr', 'copy', 'native', 'url', 'newsletter', 'csv'], '<x-ig::share-item name="csv">CSV</x-ig::share-item>');
    }

    public function test_the_global_order_moves_and_hides_items()
    {
        ShareMenu::register('newsletter', 'stubs::share-item');
        ShareMenu::order(['native', 'copy']);

        $this->assertShown(['native', 'copy']);
    }

    public function test_the_global_order_does_not_hide_an_item_the_page_adds()
    {
        ShareMenu::order(['copy']);

        $this->assertShown(['copy', 'csv'], '<x-ig::share-item name="csv">CSV</x-ig::share-item>');
    }

    public function test_the_page_order_wins_over_the_global_one_and_is_complete()
    {
        ShareMenu::order(['qr']);

        $this->assertShown(
            ['csv', 'copy'],
            '<x-ig::share-item name="csv">CSV</x-ig::share-item><x-ig::share-item name="pdf">PDF</x-ig::share-item><x-ig::share-order :items="[\'csv\', \'copy\']" />'
        );
    }

    public function test_the_global_order_can_place_an_item_only_some_pages_add()
    {
        ShareMenu::order(['csv', 'copy']);

        $this->assertShown(['copy']);
        $this->assertShown(['csv', 'copy'], '<x-ig::share-item name="csv">CSV</x-ig::share-item>');
    }

    public function test_a_page_item_replaces_the_built_in_one_of_the_same_name_in_its_place()
    {
        $this->assertShown(['qr', 'copy', 'native', 'url'], '<x-ig::share-item name="copy">Mine</x-ig::share-item>');
        $this->blade('<x-ig::share-page />')
            ->assertSee('Mine')
            ->assertDontSee('data-testid="copy-url"', false);
    }

    public function test_dots_in_the_global_order_stand_for_the_items_it_does_not_name()
    {
        ShareMenu::register('newsletter', 'stubs::share-item');
        ShareMenu::order(['native', '...', 'qr']);

        $this->assertShown(['native', 'copy', 'url', 'newsletter', 'csv', 'qr'], '<x-ig::share-item name="csv">CSV</x-ig::share-item>');
    }

    public function test_dots_in_the_page_order_stand_for_what_the_global_order_shows()
    {
        ShareMenu::order(['copy', 'qr']);

        $this->assertShown(['qr', 'copy', 'csv'], '<x-ig::share-item name="csv">CSV</x-ig::share-item><x-ig::share-order :items="[\'qr\', \'...\']" />');
    }

    public function test_unknown_and_repeated_names_are_skipped()
    {
        ShareMenu::order(['copy', 'missing', 'qr', 'copy']);

        $this->assertShown(['copy', 'qr']);
    }

    public function test_an_item_of_the_same_name_replaces_the_built_in_one_in_its_place()
    {
        ShareMenu::register('copy', 'stubs::share-item');

        $this->assertShown(['qr', 'copy', 'native', 'url']);
        $this->blade('<x-ig::share-page url="https://example.com/page" />')
            ->assertSee('Send https://example.com/page')
            ->assertDontSee('data-testid="copy-url"', false);
    }

    public function test_a_page_item_is_shown_in_the_modal_and_not_where_it_stands()
    {
        $html = (string) $this->blade('<x-ig::share-item name="csv" class="w-100"><a href="/csv">Download</a></x-ig::share-item><hr><x-ig::share-page />');

        $this->assertStringContainsString('<div class="w-100"><a href="/csv">Download</a></div>', $html);
        $this->assertSame(1, substr_count($html, 'Download'));
        $this->assertGreaterThan(strpos($html, 'share-page-items'), strpos($html, 'Download'));
    }

    public function test_items_of_the_page_stay_out_of_a_modal_sharing_another_url()
    {
        $item = '<x-ig::share-item name="csv">Download</x-ig::share-item><x-ig::share-order :items="[\'csv\']" />';

        $this->blade($item . '<x-ig::share-page url="https://example.com/page" />')
            ->assertDontSee('Download')
            ->assertSee('data-testid="copy-url"', false);
        $this->blade($item . '<x-ig::share-page url="https://example.com/page" :page="true" />')
            ->assertSee('Download')
            ->assertDontSee('data-testid="copy-url"', false);
    }

    public function test_page_items_are_gone_with_the_next_request()
    {
        $this->blade('<x-ig::share-item name="csv">CSV</x-ig::share-item><x-ig::share-order :items="[\'csv\']" />');

        $this->app->forgetScopedInstances();

        $this->assertShown(['qr', 'copy', 'native', 'url']);
    }

    /** @param  array<int, string>  $names */
    private function assertShown(array $names, string $page = ''): void
    {
        $this->blade($page);

        $this->assertSame($names, array_keys(app(ShareMenu::class)->items(['url' => '', 'svg' => '', 'shareTitle' => null])));
    }
}
