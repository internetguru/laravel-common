<?php

namespace Tests\Unit\Components;

use BladeUI\Icons\Exceptions\SvgNotFound;
use Illuminate\Support\Facades\Exceptions;
use InternetGuru\LaravelCommon\View\Components\Icon;
use InvalidArgumentException;
use Tests\TestCase;

class IconTest extends TestCase
{
    public function test_it_renders_the_icon_named_by_font_awesome_classes_as_an_inline_svg()
    {
        $html = (string) $this->blade('<x-ig::icon name="fa-solid fa-fw fa-phone" class="me-1" />');

        $this->assertStringStartsWith('<svg', trim($html));
        $this->assertStringContainsString('class="svg-inline--fa fa-fw fa-phone me-1"', $html);
        $this->assertStringContainsString('aria-hidden="true"', $html);
        $this->assertStringContainsString('height="1em"', $html);
        $this->assertStringContainsString('<path', $html);
    }

    public function test_it_leaves_out_the_style_classes_that_font_awesomes_script_would_replace()
    {
        $html = (string) $this->blade('<x-ig::icon name="fas fa-phone" />');

        $this->assertDoesNotMatchRegularExpression('/class="[^"]*\b(fas|fa-solid)\b/', $html);
    }

    public function test_it_picks_the_style_and_defaults_to_solid()
    {
        $regular = (string) $this->blade('<x-ig::icon name="fa-regular fa-circle-question" />');
        $solid = (string) $this->blade('<x-ig::icon name="fa-circle-question" />');
        $brands = (string) $this->blade('<x-ig::icon name="fa-brands fa-github" />');

        $this->assertNotSame($regular, $solid);
        $this->assertStringContainsString('<path', $brands);
    }

    public function test_it_escapes_attributes_and_writes_boolean_ones_as_bare_names()
    {
        $html = (string) $this->blade('<x-ig::icon name="fa-check" x-show="copied && \'a\' < b" x-cloak />');

        $this->assertStringContainsString('x-show="copied &amp;&amp; &#039;a&#039; &lt; b"', $html);
        $this->assertMatchesRegularExpression('/\sx-cloak[\s>]/', $html);
    }

    public function test_a_label_makes_it_an_image_instead_of_hiding_it()
    {
        $html = (string) $this->blade('<x-ig::icon name="fa-phone" aria-label="Phone" />');

        $this->assertStringContainsString('role="img"', $html);
        $this->assertStringNotContainsString('aria-hidden', $html);
    }

    public function test_it_tells_when_the_classes_name_no_icon_or_two_icons()
    {
        $this->assertRenderFails(InvalidArgumentException::class, '<x-ig::icon name="fa-solid fa-fw" />');
        $this->assertRenderFails(InvalidArgumentException::class, '<x-ig::icon name="fa-phone fa-check" />');
    }

    public function test_an_unknown_icon_fails_outside_production_and_renders_nothing_in_production()
    {
        $this->assertRenderFails(SvgNotFound::class, '<x-ig::icon name="fa-no-such-icon" />');

        $this->app['env'] = 'production';
        $this->assertSame('', trim((string) $this->blade('<x-ig::icon name="fa-no-such-icon" />')));
    }

    public function test_a_bound_attribute_is_escaped_once()
    {
        $html = (string) $this->blade('<x-ig::icon name="fa-phone" :aria-label="$label" />', ['label' => 'Tom & "Jerry"']);

        $this->assertStringContainsString('aria-label="Tom &amp; &quot;Jerry&quot;"', $html);
    }

    public function test_a_title_makes_it_an_image_too()
    {
        $html = (string) $this->blade('<x-ig::icon name="fa-phone" :title="$title" />', ['title' => 'Cost $1 & \\0']);

        $this->assertStringContainsString('role="img"', $html);
        $this->assertStringContainsString('<title>Cost $1 &amp; \\0</title>', $html);
        $this->assertStringNotContainsString('aria-hidden', $html);
    }

    public function test_an_empty_name_renders_nothing()
    {
        $this->assertSame('', trim((string) $this->blade('<x-ig::icon name=" " />')));
        $this->blade('<x-ig::print-button icon="" />')->assertDontSee('<svg', false);
        $this->blade('<x-ig::label text="Paid" icon="" />')->assertSee('Paid')->assertDontSee('<svg', false);
    }

    public function test_a_malformed_name_renders_nothing_in_production()
    {
        $this->app['env'] = 'production';

        $this->assertSame('', trim((string) $this->blade('<x-ig::icon name="fa-light fa-phone" />')));
        $this->assertSame('', trim((string) $this->blade('<x-ig::icon name="bi bi-phone" />')));
    }

    public function test_it_tells_whether_an_icon_exists_without_reporting()
    {
        $this->app['env'] = 'production';
        Exceptions::fake();

        $this->assertTrue(Icon::exists('fa-solid fa-fw fa-phone'));
        foreach (['', 'fa-solid fa-nonsense', 'phone', 'fa-phone fa-check'] as $name) {
            $this->assertFalse(Icon::exists($name), $name);
        }
        Exceptions::assertNothingReported();
    }

    /**
     * @param  class-string<\Throwable>  $expected
     */
    private function assertRenderFails(string $expected, string $blade): void
    {
        try {
            $this->blade($blade);
        } catch (\Throwable $e) {
            for ($cause = $e; $cause !== null; $cause = $cause->getPrevious()) {
                if ($cause instanceof $expected) {
                    $this->addToAssertionCount(1);

                    return;
                }
            }
            throw $e;
        }
        $this->fail("Rendering {$blade} did not fail with {$expected}.");
    }
}
