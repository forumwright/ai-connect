<?php

namespace Forumwright\AiConnect;

use Forumwright\Extend\BaseExtender;
use Forumwright\Extensions\Extension;
use Forumwright\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\SessionGuard;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Auth;

/**
 * Whether somebody has just proved who's sitting there. Core keeps when a browser signed in, but that also counts one that
 * got in by "keep me signed in", where nobody proved anything: an open computer would do.
 */
final class Fresh extends BaseExtender
{
    /** As long as core lets a change that began with the password go on. */
    private const MINUTES = 10;

    private const PROVED = 'forumwright-ai-connect.proved';

    public function boot(Application $app, Extension $extension): void
    {
        $app['events']->listen(Login::class, function (Login $e) use ($app): void {
            $guard = Auth::guard($e->guard);
            if ($app->bound('session') && $guard instanceof SessionGuard) {
                $guard->viaRemember() ? session()->forget(self::PROVED) : session([self::PROVED => [$e->user->getAuthIdentifier(), now()->getTimestamp()]]);
            }
        });
    }

    public static function is(User $member): bool
    {
        [$who, $when] = (array) session(self::PROVED) + [null, 0];

        return $who === $member->id && $when >= now()->subMinutes(self::MINUTES)->getTimestamp();
    }
}
