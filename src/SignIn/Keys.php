<?php

namespace Forumwright\AiConnect\SignIn;

use Forumwright\AiConnect\Connection;
use Forumwright\Models\User;
use Forumwright\Notifications\Tell;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Codes and keys. They're random, we keep only their prints, and each says nothing but which connection it belongs to.
 *
 *   code     what an app gets from the page, good once and for five minutes
 *   access   what it asks with, for an hour
 *   refresh  what it gets the next one with, for 60 days from the last use
 */
final class Keys
{
    private const TABLE = 'forumwright_ai_connect_keys';

    public const CODE = 'code';

    public const ACCESS = 'access';

    public const REFRESH = 'refresh';

    public const HOUR = 3600;

    /** Seconds each is good for. */
    private const GOOD = [self::CODE => 300, self::ACCESS => self::HOUR, self::REFRESH => 60 * 86400];

    // Please don't tidy these two away. They were worked out against somebody who copied an app's renewal key and has time.
    // - Seconds in which an old key brings the same new ones again. Not 0: an honest app with two processes renews twice at
    //   the same moment, and would end itself. Not more: it's the time in which a thief can be lucky.
    // - They count from the first answer, and asking again doesn't begin them anew. Else a thief who asks all the time would
    //   always hold the keys that the app gets next.
    private const AGAIN = 10;

    // - Later answers to the same key, each with other keys, for one that got lost. How many doesn't matter against a thief,
    //   since only the last one counts. It's an end that no honest app reaches, also on a server that's too slow for a while.
    private const LOST = 9;

    /**
     * @param  array<string, string>  $details
     * @param  string|null  $key  this one, if it isn't there yet
     */
    public static function make(int $connection, string $kind, array $details = [], ?int $seconds = null, ?string $key = null, ?int $after = null, int $turn = 0): string
    {
        $key ??= 'fwai_'.$kind[0].'_'.Str::random(43);
        $until = now()->addSeconds($seconds ?? self::GOOD[$kind]);
        // Two at the same moment: one writes it, and for both it's good from now on.
        if (DB::table(self::TABLE)->insertOrIgnore(['connection_id' => $connection, 'kind' => $kind, 'hash' => self::hash($key), 'details' => $details === [] ? null : json_encode($details, JSON_UNESCAPED_SLASHES), 'after_id' => $after, 'turn' => $turn, 'expires_at' => $until]) === 0) {
            DB::table(self::TABLE)->where('hash', self::hash($key))->where('connection_id', $connection)->update(['expires_at' => $until]);
        }

        return $key;
    }

    /**
     * What the app's newest key says about the site key, for one of our own beside it ("Try it"): asking with that one while
     * the site runs with another APP_KEY mustn't end what the app's own key wouldn't.
     *
     * @return array<string, string>
     */
    public static function site(int $connection): array
    {
        $newest = DB::table(self::TABLE)->where('connection_id', $connection)->whereNotNull('details')->orderByDesc('id')->value('details');

        return array_intersect_key((array) json_decode((string) $newest, true), ['site' => '']);
    }

    /** Whose key this is, if it's good now. Refused (503) while the site runs with another APP_KEY: see SiteKey. */
    public static function connection(string $key): ?Connection
    {
        $row = strlen($key) > 100 ? null : DB::table(self::TABLE)->where('hash', self::hash($key))->where('kind', self::ACCESS)->first(['id', 'connection_id', 'after_id', 'turn', 'used_at', 'details', 'expires_at']);
        if ($row === null) {
            return null;
        }
        SiteKey::look($row->details); // for one that ran out, too, or its app would try to renew just now
        if ((string) $row->expires_at <= now()->toDateTimeString()) {
            return null;
        }
        $connection = Connection::query()->find((int) $row->connection_id);
        if ($row->used_at === null) { // once for each key
            if (! self::arrived($row)) {
                $connection?->end();

                return null;
            }
            DB::table(self::TABLE)->where('id', $row->id)->update(['used_at' => now()]);
        }

        return $connection;
    }

    /**
     * An app comes with the code from the page. Once: two at the same moment, and only one gets a key. A second try with a
     * used one means that somebody else has it too, so the connection ends.
     *
     * @return array<string, mixed>
     */
    public static function forCode(string $code, string $app, string $returnTo, string $proof): array
    {
        $row = DB::table(self::TABLE)->where('hash', self::hash($code))->where('kind', self::CODE)->first();
        $said = $row === null ? [] : (array) json_decode((string) $row->details, true);
        if ($row === null || ! hash_equals((string) ($said['app'] ?? ''), $app)) {
            throw new Refused('invalid_grant', 'This code isn’t good. Connect again.');
        }
        $connection = Connection::query()->find((int) $row->connection_id);
        // The first one to mark it has it, whatever else is wrong: a code is never tried twice.
        $first = DB::table(self::TABLE)->where('id', $row->id)->whereNull('used_at')->update(['used_at' => now()]) === 1;
        if (! $first) {
            $connection?->end();
        }
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $proof, true)), '+/', '-_'), '=');
        if (! $first || $connection === null || (string) $row->expires_at <= now()->toDateTimeString() || ! hash_equals((string) ($said['return'] ?? ''), $returnTo) || ! hash_equals((string) ($said['challenge'] ?? ''), $challenge)) {
            throw new Refused('invalid_grant', 'This code isn’t good. Connect again.');
        }
        self::standing($connection);
        $connection->forceFill(['ready_at' => now()])->save();
        // "Connect" pressed twice: the first one never asked anything, and with both in the list somebody would have to pause two. Not for an
        // app on somebody's own computer: that can be another computer.
        if ($connection->isSure()) {
            Connection::query()->where('user_id', $connection->user_id)->where('app', $connection->app)->where('id', '<', $connection->id)
                ->whereNotNull('ready_at')->whereNull('ended_at')->whereNull('asked_at')->get()->each(fn (Connection $c) => $c->end());
        }
        rescue(fn () => app(Tell::class)->member($connection->user_id, 'forumwright-ai-connect.connected', (string) $connection->id));

        return self::pair($connection->id, $app);
    }

    /**
     * An app renews its key. For ten seconds an old one gets the same new ones (two processes of one app). Later it's good
     * only as long as nobody has used what it brought: then our answer got lost, and there's another one, with other keys.
     * Whoever comes with an old key that did its work, or with keys that were replaced by later ones, has copied something or
     * was copied from, and the connection ends.
     *
     * @return array<string, mixed>
     */
    public static function renew(string $key, ?string $app): array
    {
        $row = DB::table(self::TABLE)->where('hash', self::hash($key))->where('kind', self::REFRESH)->where('expires_at', '>', now())->first();
        $said = $row === null ? [] : (array) json_decode((string) $row->details, true);
        if ($row === null || ($app !== null && ! hash_equals((string) ($said['app'] ?? ''), $app))) {
            throw new Refused('invalid_grant', 'This key is over. Connect again.');
        }
        SiteKey::look($row->details); // before anything is counted
        $connection = Connection::query()->find((int) $row->connection_id);
        $turn = self::arrived($row) ? self::turn((int) $row->id) : null;
        if ($turn === null) {
            $connection?->end();
            throw new Refused('invalid_grant', 'This key was used before, or replaced by another one. To be safe, the connection is over. Connect again.');
        }
        if ($connection === null) {
            throw new Refused('invalid_grant', 'This key is over. Connect again.');
        }
        self::standing($connection);

        return self::pair($connection->id, (string) ($said['app'] ?? ''), $key, (int) $row->id, $turn);
    }

    /**
     * Somebody uses this key, so the answer it came in did arrive: that's written on the key before. False: there was a later
     * answer to that one, and this isn't it.
     *
     * This and turn() both change that one row, each only if the other hasn't: so whatever happens at the same moment, there's
     * one answer that counts, without a lock.
     */
    private static function arrived(object $row): bool
    {
        if ($row->after_id === null) {
            return true;
        }
        $before = fn () => DB::table(self::TABLE)->where('id', $row->after_id);
        if ($before()->where('last_turn', $row->turn)->whereNull('got_at')->update(['got_at' => now()]) === 1) {
            return true;
        }
        $last = $before()->value('last_turn');

        return $last !== null && (int) $last === (int) $row->turn;
    }

    /**
     * The how-manieth answer to this key this will be. 0 is the first one, and it's the same for ten seconds. Null: it did its
     * work already, or too many answers to it got lost.
     */
    private static function turn(int $id): ?int
    {
        $key = fn () => DB::table(self::TABLE)->where('id', $id);
        $stay = ['expires_at' => now()->addSeconds(self::GOOD[self::REFRESH])]; // as long as what comes after it, which asks it
        if ($key()->whereNull('used_at')->update(['used_at' => now()] + $stay) === 1) {
            return 0;
        }
        // Again when somebody else was quicker. Each round one of them gets through, so it can't take more rounds than answers.
        for ($round = 0; $round <= self::LOST; $round++) {
            $is = $key()->first(['used_at', 'got_at', 'last_turn']);
            if ($is !== null && (string) $is->used_at >= now()->subSeconds(self::AGAIN)->toDateTimeString()) {
                return (int) $is->last_turn; // still 0: used_at stays the first time
            }
            if ($is === null || $is->got_at !== null || (int) $is->last_turn >= self::LOST) {
                return null;
            }
            if ($key()->where('last_turn', $is->last_turn)->whereNull('got_at')->update(['last_turn' => $is->last_turn + 1] + $stay) === 1) {
                return $is->last_turn + 1;
            }
        }

        return null;
    }

    /** An app says goodbye. A key we don't know is no mistake: it's gone, as it should be. */
    public static function goodbye(string $key): void
    {
        $id = DB::table(self::TABLE)->where('hash', self::hash($key))->whereIn('kind', [self::ACCESS, self::REFRESH])->value('connection_id');
        if ($id !== null) {
            Connection::query()->find((int) $id)?->end();
        }
    }

    public static function forget(int $connection): void
    {
        DB::table(self::TABLE)->where('connection_id', $connection)->where('kind', '!=', self::CODE)->delete();
    }

    /**
     * @param  string|null  $old  the key they come after, its row, and the how-manieth answer to it this is
     * @return array<string, mixed>
     */
    private static function pair(int $connection, string $app, ?string $old = null, ?int $row = null, int $turn = 0): array
    {
        $make = fn (string $kind): string => self::make($connection, $kind, ['app' => $app, 'site' => SiteKey::print()], key: $old === null ? null : self::after($old, $kind, $turn), after: $row, turn: $turn);

        return ['access_token' => $make(self::ACCESS), 'token_type' => 'Bearer', 'expires_in' => self::HOUR, 'refresh_token' => $make(self::REFRESH), 'scope' => Ways::SCOPE];
    }

    /** The key that comes after this one. Without the site's own key nobody can work it out, whatever they have. */
    private static function after(string $key, string $kind, int $turn): string
    {
        return 'fwai_'.$kind[0].'_'.rtrim(strtr(base64_encode(hash_hmac('sha256', "forumwright-ai-connect|{$kind}|{$turn}|{$key}", (string) config('app.key'), true)), '+/', '-_'), '=');
    }

    private static function standing(Connection $connection): void
    {
        $member = User::query()->find($connection->user_id);
        if ($member === null || ! $connection->stands($member)) {
            $connection->end();
            throw new Refused('invalid_grant', 'This connection is over. Connect again.');
        }
    }

    private static function hash(string $key): string
    {
        return hash('sha256', $key);
    }
}
