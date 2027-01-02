<?php

namespace Forumwright\AiConnect\SignIn;

use Forumwright\Settings\Settings;

/**
 * Which APP_KEY the site runs with. A connection is sealed with it, so with another one no seal fits: after a move, a backup
 * that was put back, one container with the wrong file. That mostly passes, and it says nothing about the connection. An app
 * that's told "over" throws its keys away, so for a day it's told to come back later instead, and nothing is written about its
 * key: neither used nor counted nor prolonged. After a day it's the site's new key, and the connection is over as ever.
 *
 * Another password is something else: the key is the same then, and the seal doesn't fit. That ends it at once.
 */
final class SiteKey
{
    public const SETTING = 'forumwright-ai-connect.site_key';

    /** Seconds after which an app may ask again. The real Claude keeps to it, and its member may be sitting there. */
    public const AGAIN = 60;

    /** Seconds for which another one may be a mistake. */
    private const PASSES = 86400;

    /** It stands with each key we give out. It leads nobody back to the APP_KEY. */
    public static function print(): string
    {
        return substr(hash_hmac('sha256', 'forumwright-ai-connect|which site key', (string) config('app.key')), 0, 16);
    }

    /**
     * Since when the site has run with this one, as far as we know. Whenever it's another than the last time, the time begins
     * anew: so ask for each key we know, also when all is well, and once a day (Tidy). Never for a key we don't know.
     */
    public static function since(): int
    {
        $settings = app(Settings::class);
        $is = $settings->get(self::SETTING);
        if (! is_array($is) || ! hash_equals(self::print(), (string) ($is['print'] ?? ''))) {
            $settings->set(self::SETTING, $is = ['print' => self::print(), 'since' => now()->getTimestamp()]);
        }

        return (int) $is['since'];
    }

    /**
     * Call this first, before anything is written about a key. Keys from 0.1.0 don't say under which one they were given out:
     * for those everything is as it was.
     *
     * @param  string|null  $details  of the key, as they're kept
     */
    public static function look(?string $details): void
    {
        $since = self::since();
        $then = ((array) json_decode((string) $details, true))['site'] ?? null;
        if (is_string($then) && ! hash_equals($then, self::print()) && now()->getTimestamp() - $since < self::PASSES) {
            // The same words for everybody: they're for whoever has the key, and that may be somebody who copied it.
            throw new Refused('temporarily_unavailable', 'This site can’t answer apps at the moment. Keep your keys and try again in a few minutes.', 503);
        }
    }
}
