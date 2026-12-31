<?php

namespace Forumwright\AiConnect\Pages;

use Forumwright\Access\AuditLog;
use Forumwright\AiConnect\Connection;
use Forumwright\Members\Zones;
use Forumwright\Models\User;
use Forumwright\Settings\Settings;
use Forumwright\Support\SiteAddress;
use Illuminate\Http\Response;

/**
 * "Wasn't me", from the bell and the email. Its address proves itself, so it also works on a device where nobody is signed
 * in, and all it can do is end this one connection. Opening it ends nothing: mail programs open links by themselves.
 */
final class NotMeController
{
    public function __construct(private readonly Settings $settings, private readonly AuditLog $log) {}

    public static function url(Connection $connection): string
    {
        return SiteAddress::during(fn (): string => route('ai-connect.not-me', ['id' => $connection->id, 'proof' => self::proof($connection)]));
    }

    public function show(int $id, string $proof): Response
    {
        return $this->page($this->connection($id, $proof), false);
    }

    public function end(int $id, string $proof): Response
    {
        $connection = $this->connection($id, $proof);
        if ($connection->ended_at === null) {
            $connection->end();
            $this->log->record(User::query()->find($connection->user_id), 'forumwright_ai_connect.not_me', 'user', $connection->user_id, ['app' => $connection->name], about: $connection->user_id);
        }

        return $this->page($connection, true);
    }

    private function connection(int $id, string $proof): Connection
    {
        $connection = Connection::query()->find($id);
        abort_unless($connection !== null && hash_equals(self::proof($connection), $proof), 404);

        return $connection;
    }

    private function page(Connection $connection, bool $now): Response
    {
        return response()->view('ai-connect::not-me', ['c' => $connection, 'now' => $now, 'day' => Zones::reader($connection->made_at)?->isoFormat('LL'), 'site' => (string) $this->settings->get('site.name', config('app.name'))])
            ->withHeaders(['Cache-Control' => 'no-store, private', 'Referrer-Policy' => 'no-referrer', 'X-Frame-Options' => 'DENY', 'Content-Security-Policy' => "frame-ancestors 'none'"]);
    }

    private static function proof(Connection $connection): string
    {
        return substr(hash_hmac('sha256', "forumwright-ai-connect|not me|{$connection->id}|{$connection->user_id}", (string) config('app.key')), 0, 40);
    }
}
