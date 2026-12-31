<?php

namespace Forumwright\AiConnect\SignIn;

use Forumwright\Links\SafeFetcher;
use Forumwright\Models\User;
use Forumwright\Support\SiteAddress;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Throwable;

/**
 * Apps that name themselves by a web address (a Client ID Metadata Document), when we don't know it. A member's page never
 * opens one: it writes down that somebody waits, a job reads it, and the page asks here again.
 *
 * The address comes from outside, so it goes through two locks, and neither may ever be opened "just for a test":
 *
 * - core's SafeFetcher: every place the name leads to has to be public, and the connection goes to the very one that was
 *   checked. Its get() follows redirects, which the standard forbids here, so only its guard is used.
 * - https with the certificate checked. That's the stronger one: whatever stands inside our network would need a valid
 *   certificate for the name of whoever tries it.
 */
final class Documents
{
    public const TABLE = 'forumwright_ai_connect_apps';

    /** What ask() says. */
    public const KNOWN = 'known';

    public const WAITS = 'waits';

    public const NO = 'no';

    /** Bytes of a document, the standard's own number, and most return addresses in it. */
    private const LONGEST = 5120;

    private const RETURNS = 10;

    /** Seconds until a document is read anew, and how long the last good one stands in when that isn't possible. */
    private const DAY = 86400;

    private const WEEK = 7 * self::DAY;

    /** Seconds the page waits for the job, until somebody may try again, and until an address that failed may be tried again. */
    private const PATIENCE = 120;

    private const LOST = 600;

    private const AGAIN = 60;

    /** New lookups an hour. */
    private const EACH = 5;

    private const ALL = 60;

    /**
     * Whether an address can be one at all: https on its own port, a name with a dot that isn't a number in any spelling, a
     * path without tricks, and not this community itself.
     */
    public static function maybe(string $id): bool
    {
        return strlen($id) <= 500
            && preg_match('~^https://(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z](?:[a-z0-9-]*[a-z0-9])(?::443)?(/[A-Za-z0-9._\~!$&\'()*+,;=:@%/-]+)(?:\?[A-Za-z0-9._\~!$&\'()*+,;=:@%/?-]*)?$~D', $id, $m) === 1
            && preg_match('~/(?:\.|%2e){1,2}(?:/|$)~i', $m[1]) !== 1
            && ! SiteAddress::isOwn($id);
    }

    /**
     * What the last good look brought. Whether it's time for another one is for ask().
     *
     * @return array{name: string, returns: list<string>}|null
     */
    public function read(string $id): ?array
    {
        $row = $this->row($id);

        return $row === null || $row->good_at === null || self::since($row->good_at) >= self::WEEK ? null
            : ['name' => (string) $row->name, 'returns' => array_values(array_filter((array) json_decode((string) $row->returns, true), is_string(...)))];
    }

    /** Somebody arrived with this address. Known, or it's being read, or it can't be. */
    public function ask(string $id, User $member): string
    {
        if (! self::maybe($id)) {
            return self::NO;
        }
        $row = $this->row($id);
        if ($row !== null && self::since($row->good_at) < self::DAY) {
            return self::KNOWN;
        }
        $lastGood = fn (): string => $this->read($id) === null ? self::NO : self::KNOWN;
        if ($row !== null && self::since($row->asked_at) < self::LOST) {
            return self::since($row->asked_at) < self::PATIENCE ? self::WAITS : $lastGood();
        }
        if ($row !== null && $row->asked_at === null && self::since($row->looked_at) < self::AGAIN) {
            return $lastGood();
        }
        // Where jobs would run inside the page, nothing is looked up: that would be this very page waiting for another server.
        if (in_array(config('queue.connections.'.config('queue.default').'.driver'), ['sync', 'null', 'deferred', null], true)
            || ! RateLimiter::attempt('forumwright-ai-connect-lookup:'.$member->id, self::EACH, fn (): bool => true, 3600) || ! RateLimiter::attempt('forumwright-ai-connect-lookup', self::ALL, fn (): bool => true, 3600)) {
            return $lastGood();
        }
        DB::table(self::TABLE)->insertOrIgnore(['hash' => self::hash($id), 'address' => $id]);
        // Several at the same moment: whoever writes it down sends the job.
        if (DB::table(self::TABLE)->where('hash', self::hash($id))->where(fn ($q) => $q->whereNull('asked_at')->orWhere('asked_at', '<=', now()->subSeconds(self::LOST)))->update(['asked_at' => now()]) === 1) {
            LookUp::dispatch(self::hash($id));
        }

        return self::WAITS;
    }

    /**
     * The job's part. Only when nobody could be reached does the last good copy stay: a document that's gone, or says
     * something else now, is an answer, and it means that the old one doesn't count anymore.
     */
    public function look(string $hash): void
    {
        $row = DB::table(self::TABLE)->where('hash', $hash)->first();
        if ($row === null) {
            return;
        }
        $said = $this->open((string) $row->address);
        DB::table(self::TABLE)->where('hash', $hash)->update(['asked_at' => null, 'looked_at' => now()] + match (true) {
            is_array($said) => ['name' => $said['name'], 'returns' => json_encode($said['returns'], JSON_UNESCAPED_SLASHES), 'good_at' => now()],
            $said === false => ['name' => null, 'returns' => null, 'good_at' => null],
            default => [],
        });
    }

    /**
     * One look at the address. False: there was an answer, and it's no. Null: nobody could be reached. Which of the two is for
     * us alone: a page that tells them apart is a way to feel around in a network.
     *
     * @return array{name: string, returns: list<string>}|false|null
     */
    private function open(string $address): array|false|null
    {
        if (! self::maybe($address)) {
            return false;
        }
        // Without cURL, Guzzle would take another way and not hold on to the address that was checked.
        $guard = extension_loaded('curl') ? SafeFetcher::options($address) : null;
        if ($guard === null) {
            return SafeFetcher::lookup((string) parse_url($address, PHP_URL_HOST)) === [] ? null : false; // a name that leads nowhere, or one that leads inside
        }
        $long = false;
        $status = 0;
        try {
            $answer = Http::withOptions($guard + [
                'verify' => true, // never without it, see above
                'decode_content' => false,
                'on_headers' => function (ResponseInterface $r) use (&$status): void {
                    $status = $r->getStatusCode(); // it comes before we may have to hang up
                },
                'progress' => function (mixed $all, mixed $got) use (&$long): void {
                    if ($got > self::LONGEST) {
                        $long = true;
                        throw new RuntimeException('That’s longer than such a document may be.');
                    }
                },
            ])->withHeaders(['Accept' => 'application/json', 'Accept-Encoding' => 'identity', 'User-Agent' => 'Mozilla/5.0 (compatible; Forumwright)'])
                ->connectTimeout(3)->timeout(6)->get($address);
        } catch (Throwable) {
            return $long && ! self::isDown($status) ? false : null; // a site that's down may say so at length
        }
        if (self::isDown($answer->status())) {
            return null;
        }
        $body = $answer->body();
        if ($answer->status() !== 200 || strlen($body) > self::LONGEST || ! in_array(strtolower($answer->header('Content-Encoding')), ['', 'identity'], true) || preg_match('~^application/(?:[a-z0-9.+-]+\+)?json(?:\s*;|$)~i', trim($answer->header('Content-Type'))) !== 1) {
            return false;
        }

        return self::clean($address, json_decode($body, true, 8)) ?? false;
    }

    /** @return array{name: string, returns: list<string>}|null */
    private static function clean(string $address, mixed $said): ?array
    {
        $returns = is_array($said) ? ($said['redirect_uris'] ?? null) : null;
        // We only know "none": an app proves itself by its return address and PKCE. ChatGPT would rather use a key of its own, and
        // says beside it that it can do without (its document of December 31, 2026).
        $ways = is_array($said) ? [$said['token_endpoint_auth_method'] ?? 'none', ...(is_array($also = $said['token_endpoint_auth_methods_supported'] ?? []) ? array_values($also) : [])] : [];
        if (! is_array($said) || ($said['client_id'] ?? null) !== $address || ! is_array($returns) || $returns === [] || count($returns) > self::RETURNS || ! in_array('none', $ways, true)) {
            return null;
        }
        foreach ($returns as $one) {
            if (! is_string($one) || ! Apps::mayReturn($one)) {
                return null; // one that's wrong, and the whole document isn't to be trusted
            }
        }

        return ['name' => is_string($said['client_name'] ?? null) ? Apps::plain($said['client_name']) : '', 'returns' => array_values($returns)];
    }

    /** Whether that means "not now" and not "no". */
    private static function isDown(int $status): bool
    {
        return $status === 429 || $status >= 500;
    }

    /** Seconds since then. Never is very long ago. */
    private static function since(?string $at): int
    {
        return $at === null ? PHP_INT_MAX : (int) now()->diffInSeconds($at, true);
    }

    private function row(string $id): ?object
    {
        return DB::table(self::TABLE)->where('hash', self::hash($id))->first();
    }

    private static function hash(string $id): string
    {
        return hash('sha256', $id);
    }
}
