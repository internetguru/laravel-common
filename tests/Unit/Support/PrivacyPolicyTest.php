<?php

namespace Tests\Unit\Support;

use InternetGuru\LaravelCommon\Support\PrivacyPolicy;
use Tests\TestCase;

class PrivacyPolicyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        PrivacyPolicy::flush();
    }

    protected function tearDown(): void
    {
        PrivacyPolicy::flush();

        parent::tearDown();
    }

    public function test_sections_are_ordered_by_order_then_registration(): void
    {
        PrivacyPolicy::register('contact', 'views.contact', 100);
        PrivacyPolicy::register('app', 'views.app', 20);
        PrivacyPolicy::register('intro', 'views.intro', 0);
        PrivacyPolicy::register('oauth', 'views.oauth', 20);

        $this->assertSame(
            ['views.intro', 'views.app', 'views.oauth', 'views.contact'],
            PrivacyPolicy::sections()
        );
    }

    public function test_registering_the_same_key_replaces_the_section(): void
    {
        PrivacyPolicy::register('intro', 'views.intro', 0);
        PrivacyPolicy::register('intro', 'views.intro-override', 0);

        $this->assertSame(['views.intro-override'], PrivacyPolicy::sections());
    }
}
