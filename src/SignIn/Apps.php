<?php

namespace Forumwright\AiConnect\SignIn;

use Forumwright\Support\SiteAddress;

/**
 * Which app is asking. Three ways, none of which asks another server inside a page:
 *
 * - An app we know names itself by a web address (a Client ID Metadata Document). What's in those documents is here, read
 *   on December 31, 2026.
 * - An app we don't know introduces itself first (Dynamic Client Registration). It gets its own words back, signed, as its
 *   client_id: so nothing about it is kept here, and nobody can fill a table with inventions.
 * - A web address we don't know is read by a job (Documents), while the page waits.
 */
final class Apps
{
    public const OTHER = 'other';

    /** key => [name, address of its document, where it returns to, whether only that company can be there] */
    public const KNOWN = [
        'claude' => ['Claude', 'https://claude.ai/oauth/mcp-oauth-client-metadata', ['https://claude.ai/api/mcp/auth_callback', 'https://claude.com/api/mcp/auth_callback'], true],
        'claude-code' => ['Claude Code', 'https://claude.ai/oauth/claude-code-client-metadata', ['http://localhost/callback', 'http://127.0.0.1/callback'], false],
        'chatgpt' => ['ChatGPT', 'https://chatgpt.com/oauth/client.json', ['https://chatgpt.com/connector_platform_oauth_redirect'], true],
        'vscode' => ['Visual Studio Code', 'https://vscode.dev/oauth/client-metadata.json', ['http://127.0.0.1:33418/', 'https://vscode.dev/redirect'], false],
    ];

    /** ChatGPT also has an address of its own for each connection, and returns to the one that belongs to it. */
    private const CHATGPT = '~^https://chatgpt\.com/oauth/([A-Za-z0-9_-]{1,100})/client\.json$~D';

    private const MARK = 'fwapp.';

    private const MOST = 5;

    /** Letters of a host that we can keep (Connection::host). */
    private const HOST = 190;

    public function __construct(private readonly Documents $documents) {}

    public function find(string $id): ?App
    {
        foreach (self::KNOWN as $key => [$name, $address, $returns, $sure]) {
            if ($id === $address) {
                return new App($id, $key, $name, $returns, $sure);
            }
        }
        if (preg_match(self::CHATGPT, $id, $m) === 1) {
            return new App($id, 'chatgpt', 'ChatGPT', ['https://chatgpt.com/connector/oauth/'.$m[1]], true);
        }

        return $this->introduced($id);
    }

    /**
     * What a job read at the app's own web address (Documents::ask() says when it's time for that). For one we know it's only asked when it wants to return somewhere new:
     * that counts when it's the same company's host as before, so a change over there doesn't wait for our next version.
     */
    public function fromDocument(string $id): ?App
    {
        $said = $this->documents->read($id);
        if ($said === null) {
            return null;
        }
        foreach (self::KNOWN as $key => [$name, $address, $theirs, $sure]) {
            if ($id === $address) {
                $hosts = array_map(App::place(...), $theirs);

                return new App($id, $key, $name, [...$theirs, ...array_values(array_filter($said['returns'], fn (string $to): bool => in_array(App::place($to), $hosts, true)))], $sure);
            }
        }

        return self::named($id, $said['name'], $said['returns']);
    }

    /**
     * An app introduces itself. Its client_id is what it said, with our signature.
     *
     * @param  array<mixed>  $said
     */
    public function introduce(array $said): App
    {
        $returns = $said['redirect_uris'] ?? null;
        if (! is_array($returns) || $returns === [] || count($returns) > self::MOST) {
            throw new Refused('invalid_redirect_uri', 'Send 1 to '.self::MOST.' addresses in redirect_uris.');
        }
        foreach ($returns as $one) {
            if (! is_string($one) || ! self::mayReturn($one)) {
                throw new Refused('invalid_redirect_uri', 'Each address in redirect_uris has to begin with https://, or with http://localhost for an app on somebody’s own computer, and have no "#". It can’t be on this community’s own site.');
            }
        }
        $name = is_string($said['client_name'] ?? null) ? self::plain($said['client_name']) : '';
        $what = self::pack((string) json_encode([$name, array_values($returns)], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        return $this->introduced(self::MARK.$what.'.'.self::sign($what)) ?? throw new Refused('invalid_client_metadata', 'That can’t be read.');
    }

    private function introduced(string $id): ?App
    {
        $parts = explode('.', $id);
        if (count($parts) !== 3 || $parts[0].'.' !== self::MARK || ! hash_equals(self::sign($parts[1]), $parts[2])) {
            return null;
        }
        $said = json_decode((string) base64_decode(strtr($parts[1], '-_', '+/')), true);
        if (! is_array($said) || ! is_string($said[0] ?? null) || ! is_array($said[1] ?? null)) {
            return null;
        }

        return self::named($id, $said[0], array_values(array_filter($said[1], is_string(...))));
    }

    /** @param list<string> $returns */
    private static function named(string $id, string $name, array $returns): App
    {
        // Whatever it calls itself: one that only ever returns to an address of Claude's is Claude.
        foreach (self::KNOWN as $key => [$known, , $theirs, $sure]) {
            if ($sure && $returns !== [] && array_diff($returns, $theirs) === []) {
                return new App($id, $key, $known, $returns, true);
            }
        }

        return new App($id, self::OTHER, $name, $returns, false);
    }

    /** Whether an app may return there at all. */
    public static function mayReturn(string $address): bool
    {
        if (strlen($address) > 500 || preg_match('/[\s#\\\\<>"\x00-\x1f\x7f-\xff]/', $address) === 1) {
            return false;
        }
        $p = parse_url($address);

        // Not to ourselves: "it returns to" and our own name would look like us.
        return is_array($p) && ! isset($p['user']) && (App::isOnOwnComputer($address) || (($p['scheme'] ?? '') === 'https' && str_contains((string) ($p['host'] ?? ''), '.') && strlen((string) ($p['host'] ?? '')) <= self::HOST && ! SiteAddress::isOwn($address)));
    }

    /** A name somebody else chose: short, and only letters that show. */
    public static function plain(string $name): string
    {
        return mb_substr(trim((string) preg_replace(['/[\p{C}\p{Z}]+/u', '/[^\p{L}\p{N}\p{M} .,&+\'()-]/u'], [' ', ''], mb_scrub($name))), 0, 60);
    }

    private static function pack(string $what): string
    {
        return rtrim(strtr(base64_encode($what), '+/', '-_'), '=');
    }

    private static function sign(string $what): string
    {
        return self::pack(hash_hmac('sha256', 'forumwright-ai-connect|'.$what, (string) config('app.key'), true));
    }
}
