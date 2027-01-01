<?php

namespace InternetGuru\LaravelCommon\Listeners;

use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Log;
use InternetGuru\LaravelCommon\Support\EmailRule;

class BlockEmail
{
    /** @return false|null false stops the sending; anything else would keep later listeners from being asked */
    public function handle(MessageSending $event): ?false
    {
        if (! EmailRule::isBroken()) {
            return null;
        }
        $mailer = config('mail.default');
        Log::error('Email blocked: illegal email configuration', [
            'mailer' => $mailer,
            'host' => config("mail.mailers.{$mailer}.host"),
            'subject' => $event->message->getSubject(),
        ]);

        return false;
    }
}
