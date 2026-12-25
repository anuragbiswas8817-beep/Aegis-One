<?php

declare(strict_types=1);

namespace AegisOne\Actions\Users;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Session;
use AegisOne\Contracts\Users\CompletesLogins;
use AegisOne\Data\LoginCheckpoint;
use AegisOne\Data\LoginResult;
use AegisOne\Events\Auth\DirectLogin;
use AegisOne\Facades\Activity;
use AegisOne\Models\User;

final readonly class CompleteLogin implements CompletesLogins
{
    private const string CHECKPOINT_KEY = 'auth_confirmation_token';

    private const string INTENDED = '/';

    public function complete(User $user): LoginResult
    {
        if (! $user->use_totp) {
            return $this->establish($user);
        }

        Activity::event('auth:checkpoint')->withRequestMetadata()->subject($user)->log();

        $checkpoint = LoginCheckpoint::issue($user->id);
        Session::put(self::CHECKPOINT_KEY, $checkpoint);

        return LoginResult::checkpoint($user, $checkpoint, self::INTENDED);
    }

    public function establish(User $user): LoginResult
    {
        Session::remove(self::CHECKPOINT_KEY);
        Session::regenerate();

        Auth::guard()->login($user, true);

        Event::dispatch(new DirectLogin($user, true));

        return LoginResult::established($user, self::INTENDED);
    }

    public function pendingCheckpoint(): ?LoginCheckpoint
    {
        $checkpoint = Session::get(self::CHECKPOINT_KEY);

        return LoginCheckpoint::isPending($checkpoint) ? $checkpoint : null;
    }
}
