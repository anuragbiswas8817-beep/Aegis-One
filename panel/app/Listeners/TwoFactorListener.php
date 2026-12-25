<?php

declare(strict_types=1);

namespace AegisOne\Listeners;

use Illuminate\Contracts\Events\Dispatcher;
use AegisOne\Events\Auth\ProvidedAuthenticationToken;
use AegisOne\Extensions\Illuminate\Events\Contracts\SubscribesToEvents;
use AegisOne\Facades\Activity;

class TwoFactorListener implements SubscribesToEvents
{
    public function __invoke(ProvidedAuthenticationToken $event): void
    {
        Activity::event($event->recovery ? 'auth:recovery-token' : 'auth:token')
            ->withRequestMetadata()
            ->subject($event->user)
            ->log();
    }

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(ProvidedAuthenticationToken::class, self::class);
    }
}
