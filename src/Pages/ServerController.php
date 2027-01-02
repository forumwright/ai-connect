<?php

namespace Forumwright\AiConnect\Pages;

use Forumwright\AiConnect\Asking;
use Forumwright\AiConnect\Connection;
use Forumwright\AiConnect\Protocol\Server;
use Forumwright\AiConnect\SignIn\Apps;
use Forumwright\AiConnect\SignIn\Keys;
use Forumwright\AiConnect\SignIn\Refused;
use Forumwright\AiConnect\SignIn\SiteKey;
use Forumwright\AiConnect\SignIn\Ways;
use Forumwright\Models\User;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Mcp\Server\Middleware\ValidateMcpHeaders;
use Laravel\Mcp\Server\Transport\HttpTransport;
use Symfony\Component\HttpFoundation\Response;

/** The address apps talk to: one question, one answer, nothing kept open. */
final class ServerController
{
    /** Bytes of one question. */
    private const LONGEST = 1_000_000;

    public function ask(Request $request, Application $app, ValidateMcpHeaders $headers): Response
    {
        $key = (string) $request->bearerToken();
        try {
            $connection = $key === '' ? null : Keys::connection($key);
        } catch (Refused $e) {
            return self::problem($e->status, -32000, $e->getMessage())->withHeaders(['Retry-After' => (string) SiteKey::AGAIN, 'Cache-Control' => 'no-store']);
        }
        $member = $connection === null ? null : User::query()->with('assignedRoles')->find($connection->user_id);
        if ($connection === null || $member === null || ! $connection->stands($member)) {
            $connection?->end(); // over is over: it doesn't come back with its member

            return $this->who($key !== '');
        }
        if (! $this->mayAsk($request, $connection)) {
            return self::problem(403, -32600, 'Requests from this website aren’t taken.');
        }
        if (strlen($request->getContent()) > self::LONGEST) {
            return self::problem(413, -32600, 'That’s too long for one question.');
        }
        $app->instance(Asking::class, $who = new Asking($member, $connection));
        try {
            $response = $headers->handle($request, function (Request $request) use ($app, $who): Response {
                $transport = new HttpTransport($request);
                $app->make(Server::class, ['transport' => $transport, 'who' => $who])->start();

                return $transport->run();
            });
        } finally {
            $app->forgetInstance(Asking::class);
        }
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }

    /** Somebody pasted the address into a browser: they want to know how to connect. For an app there's only POST. */
    public function other(Request $request): Response
    {
        if ($request->isMethod('GET') && str_contains((string) $request->header('Accept'), 'text/html')) {
            return new RedirectResponse(route('ai-connect.own'));
        }

        return self::problem(405, -32600, 'Only POST.')->withHeaders(['Allow' => 'POST']);
    }

    /** Always JSON and always 401: this is how an app finds the sign-in. */
    private function who(bool $hadKey): JsonResponse
    {
        return self::problem(401, -32001, $hadKey ? 'This connection is over. Connect again.' : 'Sign in first.')
            ->withHeaders(['WWW-Authenticate' => 'Bearer '.($hadKey ? 'error="invalid_token", ' : '').'resource_metadata="'.Ways::place().'", scope="'.Ways::SCOPE.'"', 'Cache-Control' => 'no-store']);
    }

    /**
     * Whether a website may ask from somebody's browser. A key is needed either way and browsers never send one by themselves,
     * so this is a second lock: ourselves, the member's own computer, and the place this very app returns to.
     */
    private function mayAsk(Request $request, Connection $connection): bool
    {
        $origin = (string) $request->header('Origin');
        if ($origin === '') {
            return true;
        }
        $host = strtolower((string) parse_url($origin, PHP_URL_HOST));

        return $host !== '' && in_array($host, ['localhost', '127.0.0.1', '[::1]', strtolower((string) parse_url(Ways::server(), PHP_URL_HOST)), $connection->host, ...array_map(fn (string $to): string => (string) parse_url($to, PHP_URL_HOST), array_merge(...array_map(fn (array $k): array => [$k[1], ...$k[2]], array_values(Apps::KNOWN))))], true);
    }

    private static function problem(int $status, int $code, string $why): JsonResponse
    {
        return new JsonResponse(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => $code, 'message' => $why]], $status);
    }
}
