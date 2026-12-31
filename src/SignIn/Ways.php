<?php

namespace Forumwright\AiConnect\SignIn;

use Forumwright\Support\SiteAddress;

/** Our addresses, and the two documents that name them. All are built from the site's own address, never from the one somebody asked by. */
final class Ways
{
    /** Never changes: Claude's directory knows us by it, and every connected app keeps it. */
    public const PATH = 'forumwright-mcp';

    /** The one thing a key is for. What an app may do stands in Connection, not here: apps don't ask for more reliably. */
    public const SCOPE = 'community';

    /** The server's address, as people paste it. */
    public static function server(): string
    {
        return self::root().'/'.self::PATH;
    }

    /** The name of our sign-in. It has a path, so an app that finds nothing at /.well-known asks below our own address. */
    public static function issuer(): string
    {
        return self::server();
    }

    /** Where a refused app is sent: below our own address, where no host answers by itself. */
    public static function place(): string
    {
        return self::server().'/.well-known/oauth-protected-resource';
    }

    /** Whether this names our server: some apps add a slash, some write the host in capitals. */
    public static function isServer(string $said): bool
    {
        $same = fn (string $url): string => preg_match('~^(https?://[^/?#]+)([^?#]*)$~i', $url, $m) === 1 ? strtolower($m[1]).rtrim($m[2], '/') : '';

        return $same($said) !== '' && $same($said) === $same(self::server());
    }

    /** @return array<string, mixed> RFC 9728 */
    public static function aboutServer(): array
    {
        return [
            'resource' => self::server(),
            'authorization_servers' => [self::issuer()],
            'scopes_supported' => [self::SCOPE],
            'bearer_methods_supported' => ['header'],
            'resource_name' => 'Forumwright',
        ];
    }

    /** @return array<string, mixed> RFC 8414, with what MCP wants beside it */
    public static function aboutSignIn(): array
    {
        $at = self::server();

        return [
            'issuer' => self::issuer(),
            'authorization_endpoint' => $at.'/connect',
            'token_endpoint' => $at.'/token',
            'registration_endpoint' => $at.'/register',
            'revocation_endpoint' => $at.'/revoke',
            'response_types_supported' => ['code'],
            'response_modes_supported' => ['query'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'code_challenge_methods_supported' => ['S256'],
            'token_endpoint_auth_methods_supported' => ['none'],
            'revocation_endpoint_auth_methods_supported' => ['none'],
            'scopes_supported' => [self::SCOPE, 'offline_access'],
            'client_id_metadata_document_supported' => true,
            'authorization_response_iss_parameter_supported' => true,
        ];
    }

    private static function root(): string
    {
        return rtrim(SiteAddress::root(), '/');
    }
}
