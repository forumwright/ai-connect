<?php

namespace Forumwright\AiConnect;

use Forumwright\Extend\BaseExtender;
use Forumwright\Extensions\Extension;
use Forumwright\Models\User;
use Illuminate\Contracts\Foundation\Application;

/**
 * What happens to an account happens to its connections, at that moment: another password, signed out everywhere, suspended
 * or erased, and they're over. Being let back in doesn't bring them back: if somebody else was in the account, neither
 * should their app be. Whatever changes an account without telling anybody is noticed at the next call (Connection::stands).
 */
final class Account extends BaseExtender
{
    public function boot(Application $app, Extension $extension): void
    {
        $app['events']->listen('eloquent.updated: '.User::class, function (User $member): void {
            if (! $member->wasChanged(['password', 'signed_out_at', 'suspended_at', 'anonymized_at'])) {
                return;
            }
            $before = Connection::seal($member, (string) $member->getRawOriginal('password'));
            foreach (Connection::query()->where('user_id', $member->id)->whereNull('ended_at')->get() as $c) {
                if (self::sameInAnotherHash($member) && hash_equals($c->seal, $before)) {
                    $c->forceFill(['seal' => Connection::seal($member)])->save();
                }
                $c->stands($member) || $c->end();
            }
        });
    }

    /**
     * The site hashes passwords harder than before, so Laravel stores the same one anew when somebody signs in. A new password
     * always comes with a new remember_token; this doesn't.
     */
    private static function sameInAnotherHash(User $member): bool
    {
        $how = fn (?string $hash): array => array_intersect_key(password_get_info((string) $hash), ['algo' => 0, 'options' => 0]);

        return $member->wasChanged('password') && ! $member->wasChanged('remember_token') && $how($member->getRawOriginal('password')) !== $how($member->getAuthPassword());
    }
}
