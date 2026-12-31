<?php

namespace Tests\Unit\Listeners;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use InternetGuru\LaravelCommon\Contracts\EssentialNotification;
use Tests\TestCase;

class HoldBackNotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'array', 'ig-common.safe.enabled' => true, 'ig-common.safe.essential_notifications' => []]);
    }

    private function mailsSentBy(Notification $notification): int
    {
        app('mailer')->getSymfonyTransport()->flush();
        NotificationFacade::route('mail', 'jane@example.com')->notifyNow($notification);

        return app('mailer')->getSymfonyTransport()->messages()->count();
    }

    public function test_safe_mode_holds_back_what_is_not_essential()
    {
        $this->assertSame(0, $this->mailsSentBy(new Newsletter));
        $this->assertSame(1, $this->mailsSentBy(new SignInCode));
    }

    public function test_the_application_lists_its_essential_notifications()
    {
        config(['ig-common.safe.essential_notifications' => [Newsletter::class]]);

        $this->assertSame(1, $this->mailsSentBy(new Newsletter));
    }

    public function test_without_a_list_nothing_is_held_back()
    {
        config(['ig-common.safe.essential_notifications' => null]);

        $this->assertSame(1, $this->mailsSentBy(new Newsletter));
    }

    public function test_nothing_is_held_back_outside_safe_mode()
    {
        config(['ig-common.safe.enabled' => false]);

        $this->assertSame(1, $this->mailsSentBy(new Newsletter));
    }
}

class Newsletter extends Notification
{
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)->line('News');
    }
}

class SignInCode extends Newsletter implements EssentialNotification {}
