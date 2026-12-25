<?php

declare(strict_types=1);

namespace AegisOne\Observers;

use AegisOne\Events\Subuser\Created;
use AegisOne\Events\Subuser\Creating;
use AegisOne\Events\Subuser\Deleted;
use AegisOne\Events\Subuser\Deleting;
use AegisOne\Models\Subuser;
use AegisOne\Notifications\AddedToServer;
use AegisOne\Notifications\RemovedFromServer;

class SubuserObserver
{
    /**
     * Listen to the Subuser creating event.
     */
    public function creating(Subuser $subuser): void
    {
        event(new Creating($subuser));
    }

    /**
     * Listen to the Subuser created event.
     */
    public function created(Subuser $subuser): void
    {
        event(new Created($subuser));

        $subuser->user->notify(new AddedToServer([
            'user' => $subuser->user->name_first ?? $subuser->user->username,
            'name' => $subuser->server->name,
            'uuidShort' => $subuser->server->uuidShort,
        ]));
    }

    /**
     * Listen to the Subuser deleting event.
     */
    public function deleting(Subuser $subuser): void
    {
        event(new Deleting($subuser));
    }

    /**
     * Listen to the Subuser deleted event.
     */
    public function deleted(Subuser $subuser): void
    {
        event(new Deleted($subuser));

        $subuser->user->notify(new RemovedFromServer([
            'user' => $subuser->user->name_first ?? $subuser->user->username,
            'name' => $subuser->server->name,
        ]));
    }
}
