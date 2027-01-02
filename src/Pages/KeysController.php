<?php

namespace Forumwright\AiConnect\Pages;

use Forumwright\AiConnect\SignIn\Apps;
use Forumwright\AiConnect\SignIn\Keys;
use Forumwright\AiConnect\SignIn\Refused;
use Forumwright\AiConnect\SignIn\SiteKey;
use Forumwright\AiConnect\SignIn\Ways;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Where apps get, renew and give back their keys, and where one we don't know introduces itself. */
final class KeysController
{
    public function token(Request $request): JsonResponse
    {
        return $this->say(function () use ($request): array {
            $said = fn (string $what): string => is_string($v = $request->post($what)) && strlen($v) <= 8000 ? $v : '';
            if ($said('resource') !== '' && ! Ways::isServer($said('resource'))) {
                throw new Refused('invalid_target', 'These keys are only good for '.Ways::server().'.');
            }

            return match ($said('grant_type')) {
                'authorization_code' => Keys::forCode($said('code'), $said('client_id'), $said('redirect_uri'), $said('code_verifier')),
                'refresh_token' => Keys::renew($said('refresh_token'), $said('client_id') === '' ? null : $said('client_id')),
                default => throw new Refused('unsupported_grant_type', 'Use authorization_code or refresh_token.'),
            };
        });
    }

    public function register(Request $request, Apps $apps): JsonResponse
    {
        return $this->say(function () use ($request, $apps): array {
            $app = $apps->introduce($request->json()->all());

            return array_filter(['client_id' => $app->id, 'client_id_issued_at' => now()->getTimestamp(), 'client_name' => $app->name, 'redirect_uris' => $app->returns,
                'grant_types' => ['authorization_code', 'refresh_token'], 'response_types' => ['code'], 'token_endpoint_auth_method' => 'none', 'scope' => Ways::SCOPE.' offline_access'], fn (mixed $v): bool => $v !== '');
        }, 201);
    }

    public function revoke(Request $request): JsonResponse
    {
        return $this->say(function () use ($request): array {
            $key = $request->post('token');
            if (! is_string($key) || $key === '') {
                throw new Refused('invalid_request', 'Send the key as "token".');
            }
            Keys::goodbye($key);

            return [];
        });
    }

    /** @param \Closure(): array<string, mixed> $do */
    private function say(\Closure $do, int $status = 200): JsonResponse
    {
        try {
            $what = $do();
        } catch (Refused $e) {
            [$what, $status] = [['error' => $e->error, 'error_description' => $e->getMessage()], $e->status];
        }

        return response()->json($what === [] ? (object) [] : $what, $status, ['Cache-Control' => 'no-store', 'Pragma' => 'no-cache'] + ($status === 503 ? ['Retry-After' => (string) SiteKey::AGAIN] : []), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
