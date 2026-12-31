<?php

namespace InternetGuru\LaravelCommon\Listeners;

use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Facades\Log;
use InternetGuru\LaravelCommon\Contracts\EssentialNotification;
use InternetGuru\LaravelCommon\Support\SafeMode;

class HoldBackNotification
{
    /** @return false|null false stops the sending; anything else would keep later listeners from being asked */
    public function handle(NotificationSending $event): ?false
    {
        $essential = config('ig-common.safe.essential_notifications');
        if ($event->channel !== 'mail' || ! is_array($essential) || ! SafeMode::active()) {
            return null;
        }

        foreach ([EssentialNotification::class, ...$essential] as $class) {
            if ($event->notification instanceof $class) {
                return null;
            }
        }
        Log::notice('Email not sent in safe mode', ['notification' => $event->notification::class]);

        return false;
    }
}
