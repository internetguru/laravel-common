<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Log;
use InternetGuru\LaravelCommon\Support\PrivacyPolicy;
use Tests\TestCase;

class PrivacyPageTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        // The route and footer link are only registered when the application opts in.
        $app['config']->set('ig-common.privacy.enabled', true);
        $app['config']->set('languages', ['en' => 'English', 'cs' => 'Česky']);
        $app['config']->set('mail.from.address', 'from@example.com');
    }

    protected function tearDown(): void
    {
        PrivacyPolicy::resolveEmailUsing(null);

        parent::tearDown();
    }

    public function test_privacy_page_renders_the_registered_sections(): void
    {
        config(['ig-common.privacy.email' => 'dpo@example.com']);

        $this->get('/privacy')
            ->assertOk()
            ->assertSee('Privacy Policy')
            ->assertSee('Data we process to run the site')
            ->assertSee('Your rights')
            ->assertSee('dpo@example.com');
    }

    public function test_application_resolver_supplies_the_contact_email(): void
    {
        config(['ig-common.privacy.email' => 'dpo@example.com']);
        PrivacyPolicy::resolveEmailUsing(fn () => 'owner@shop.example');

        $this->get('/privacy')
            ->assertOk()
            ->assertSee('owner@shop.example')
            ->assertDontSee('dpo@example.com');
    }

    public function test_resolver_without_a_value_falls_back_to_the_config_email(): void
    {
        config(['ig-common.privacy.email' => 'dpo@example.com']);
        PrivacyPolicy::resolveEmailUsing(fn () => null);

        $this->get('/privacy')
            ->assertOk()
            ->assertSee('dpo@example.com');
    }

    public function test_missing_contact_email_fails_the_page_on_debug(): void
    {
        config(['app.debug' => true, 'ig-common.privacy.email' => null]);

        $this->get('/privacy')->assertStatus(500);
    }

    public function test_missing_contact_email_shows_a_placeholder_with_a_warning_in_production(): void
    {
        config(['app.debug' => false, 'ig-common.privacy.email' => null]);

        Log::shouldReceive('warning')->once();

        $this->get('/privacy')
            ->assertOk()
            ->assertSee('(contact email not provided)')
            ->assertDontSee('from@example.com')
            ->assertDontSee('mailto:', false);
    }
}
