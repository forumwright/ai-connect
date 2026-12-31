<?php

namespace Forumwright\AiConnect\Pages;

use Forumwright\Access\AuditLog;
use Forumwright\Access\TwoFactor;
use Forumwright\AiConnect\Allowed;
use Forumwright\AiConnect\Connection;
use Forumwright\AiConnect\Fresh;
use Forumwright\AiConnect\SignIn\App;
use Forumwright\AiConnect\SignIn\Apps;
use Forumwright\AiConnect\SignIn\Documents;
use Forumwright\AiConnect\SignIn\Keys;
use Forumwright\AiConnect\SignIn\Ways;
use Forumwright\Models\User;
use Forumwright\Settings\Settings;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * "Let Claude in?" Whoever is here has signed in the usual way. First comes who's asking and where it returns to: if that
 * isn't right, we send nobody anywhere. Every other mistake goes back to the app, as the standard wants it.
 */
final class ConnectController
{
    /** Seconds the page may stay open before somebody says yes. A yes counts once. */
    private const OPEN = 600;

    public function __construct(private readonly Apps $apps, private readonly Documents $documents, private readonly Allowed $allowed, private readonly Settings $settings, private readonly TwoFactor $two) {}

    public function ask(Request $request): Response|RedirectResponse
    {
        $me = $this->me($request);
        $said = fn (string $what): string => is_string($v = $request->query($what)) ? $v : '';
        $app = strlen($said('client_id')) > 6000 ? null : $this->apps->find($said('client_id'));
        $back = fn (?App $app): string => $said('redirect_uri') === '' && $app !== null && count($app->returns) === 1 ? $app->returns[0] : $said('redirect_uri');
        // An address we don't know, or one we know that wants to return somewhere new: a job reads what stands there.
        if (($app === null || ! $app->returnsTo($back($app))) && $this->allowed->mayConnect($me)) {
            $state = $this->documents->ask($said('client_id'), $me);
            if ($state === Documents::WAITS) {
                return $this->page('ai-connect::wait', ['place' => App::place($said('client_id'))])->withHeaders(['Refresh' => '3']);
            }
            $app = $state === Documents::KNOWN ? $this->apps->fromDocument($said('client_id')) : $app;
        }
        $return = $back($app);
        if ($app === null || ! $app->returnsTo($return)) {
            return $this->page('ai-connect::stop', ['why' => $app === null ? (str_starts_with($said('client_id'), 'https://') ? 'unknown' : 'app') : 'return'], 400);
        }
        $state = $said('state');
        $wrong = match (true) {
            $said('response_type') !== 'code' => ['unsupported_response_type', 'Use response_type=code.'],
            preg_match('/^[A-Za-z0-9_-]{43}$/D', $said('code_challenge')) !== 1 || $said('code_challenge_method') !== 'S256' => ['invalid_request', 'PKCE with S256 is needed: code_challenge and code_challenge_method=S256.'],
            $said('resource') !== '' && ! Ways::isServer($said('resource')) => ['invalid_target', 'This sign-in is only for '.Ways::server().'.'],
            default => null,
        };
        if ($wrong !== null && ! $app->sure && ! App::isOnOwnComputer($return)) {
            // Anybody can introduce an app and write such a link. Nobody goes to a stranger's site before they've seen whose it is.
            return $this->page('ai-connect::stop', ['why' => 'wrong', 'more' => $wrong[1]], 400);
        }
        if ($wrong !== null) {
            return $this->back($return, ['error' => $wrong[0], 'error_description' => $wrong[1]], $state);
        }
        if (! $this->allowed->mayConnect($me)) {
            return $this->page('ai-connect::stop', ['why' => 'right'], 403);
        }

        // What was checked is what comes back with the yes: nobody can swap a part of it, or use it for somebody else.
        return $this->question($me, $app, ['for' => self::class, 'id' => Str::random(24), 'me' => $me->id, 'app' => $app->id, 'return' => $return, 'challenge' => $said('code_challenge'), 'state' => $state, 'until' => now()->addSeconds(self::OPEN)->getTimestamp()]);
    }

    /** @param array<string, string|int> $ticket */
    private function question(User $me, App $app, array $ticket, bool $wrong = false): Response
    {
        return $this->page('ai-connect::connect', [
            'app' => $app, 'me' => $me, 'site' => (string) $this->settings->get('site.name', config('app.name')), 'place' => App::place((string) $ticket['return']), 'here' => App::isOnOwnComputer((string) $ticket['return']),
            'ticket' => Crypt::encryptString((string) json_encode($ticket)), 'wrong' => $wrong,
            // As for a new email address: an open computer isn't its owner. Whoever has just signed in isn't asked twice.
            'password' => Fresh::is($me) ? null : $this->two->hasPassword($me),
        ], $wrong ? 422 : 200);
    }

    public function answer(Request $request, AuditLog $log): Response|RedirectResponse
    {
        $me = $this->me($request);
        try {
            $ticket = json_decode(Crypt::decryptString((string) $request->input('ticket')), true);
        } catch (DecryptException) {
            $ticket = null;
        }
        $app = is_array($ticket) && ($ticket['for'] ?? '') === self::class ? $this->apps->find((string) $ticket['app']) ?? $this->apps->fromDocument((string) $ticket['app']) : null;
        if (! is_array($ticket) || $app === null || $ticket['me'] !== $me->id || $ticket['until'] < now()->getTimestamp()) {
            return $this->page('ai-connect::stop', ['why' => 'late'], 400);
        }
        if ($request->input('answer') !== 'yes') {
            return $this->back($ticket['return'], ['error' => 'access_denied', 'error_description' => 'The member said no.'], $ticket['state']);
        }
        if (! $this->allowed->mayConnect($me)) {
            return $this->page('ai-connect::stop', ['why' => 'right'], 403);
        }
        if (Connection::of($me)->count() >= Connection::MOST) {
            return $this->page('ai-connect::stop', ['why' => 'many'], 403);
        }
        $password = $request->input('password');
        if (! Fresh::is($me) && (! $this->two->hasPassword($me) || ! is_string($password) || ! Hash::check($password, $me->getAuthPassword()))) {
            return $this->question($me, $app, $ticket, true);
        }
        if (! Cache::add('forumwright-ai-connect-yes:'.$ticket['id'], 1, self::OPEN)) {
            return $this->page('ai-connect::stop', ['why' => 'twice'], 400);
        }
        $connection = Connection::query()->create([
            'user_id' => $me->id, 'app' => $app->key, 'name' => $app->name === '' ? __('ai-connect::page.app') : $app->name, 'host' => App::place($ticket['return']), 'may' => Connection::READ,
            'seal' => Connection::seal($me), 'made_at' => now(),
        ]);
        $code = Keys::make($connection->id, Keys::CODE, ['app' => $app->id, 'return' => $ticket['return'], 'challenge' => $ticket['challenge']]);
        $log->record($me, 'forumwright_ai_connect.connected', 'user', $me->id, ['app' => $connection->name], about: $me->id);

        return $this->back($ticket['return'], ['code' => $code], $ticket['state']);
    }

    /** @param array<string, string> $with */
    private function back(string $address, array $with, string $state): RedirectResponse
    {
        $with += ($state === '' ? [] : ['state' => $state]) + ['iss' => Ways::issuer()];

        return new RedirectResponse($address.(str_contains($address, '?') ? '&' : '?').http_build_query($with, encoding_type: PHP_QUERY_RFC3986), 302, ['Cache-Control' => 'no-store', 'Referrer-Policy' => 'no-referrer']);
    }

    /**
     * Never in somebody else's page: a click there could be a yes here.
     *
     * @param  array<string, mixed>  $with
     */
    private function page(string $view, array $with, int $status = 200): Response
    {
        return response()->view($view, $with, $status)->withHeaders(['Cache-Control' => 'no-store, private', 'X-Frame-Options' => 'DENY', 'Content-Security-Policy' => "frame-ancestors 'none'; base-uri 'self'; object-src 'none'"]);
    }

    private function me(Request $request): User
    {
        $me = $request->user();
        abort_unless($me instanceof User, 403);

        return $me;
    }
}
