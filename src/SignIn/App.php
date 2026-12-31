<?php

namespace Forumwright\AiConnect\SignIn;

/** Who wants to be let in: an app, as far as we can tell. */
final readonly class App
{
    /**
     * @param  string  $id  its client_id
     * @param  string  $key  the one we know, or "other"
     * @param  string  $name  ours for the ones we know, else what it calls itself
     * @param  list<string>  $returns  where it may return to
     * @param  bool  $sure  it returns to an address only that company has. An app on somebody's own computer is never sure
     */
    public function __construct(public string $id, public string $key, public string $name, public array $returns, public bool $sure) {}

    /** What the page says in big letters: a name only when we're sure. Any other stands below, in quotes. */
    public function headline(): string
    {
        return $this->sure ? $this->name : __('ai-connect::page.connect.this');
    }

    /** Whether it may return there: letter for letter. On the member's own computer the port is its own business. */
    public function returnsTo(string $address): bool
    {
        if (in_array($address, $this->returns, true)) {
            return true;
        }
        $plain = self::withoutPort($address);

        return $plain !== null && in_array($plain, array_filter(array_map(self::withoutPort(...), $this->returns)), true);
    }

    /** "http://localhost:51234/callback" is "http://localhost/callback". Null when it isn't on the own computer. */
    private static function withoutPort(string $address): ?string
    {
        return preg_match('~^http://(localhost|127\.0\.0\.1|\[::1\])(?::\d{1,5})?(/[^\s#]*)?$~D', $address, $m) === 1 ? 'http://'.$m[1].($m[2] ?? '') : null;
    }

    public static function isOnOwnComputer(string $address): bool
    {
        return self::withoutPort($address) !== null;
    }

    /** What the page names: the place it goes back to, not the name an app gives itself. */
    public static function place(string $address): string
    {
        return self::isOnOwnComputer($address) ? 'localhost' : strtolower((string) parse_url($address, PHP_URL_HOST));
    }
}
