<?php

namespace Forumwright\AiConnect;

use Forumwright\Extend\BaseExtender;
use Forumwright\Extensions\Extension;
use Forumwright\Members\ExportingAccount;
use Forumwright\Privacy\PersonalData as Data;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/** What's kept about members, what becomes of it when an account is erased, and their copy of it. */
final class MembersData extends BaseExtender
{
    private const FILE = 'ai-connect/ai-connect.json';

    public static function declare(Data $data): Data
    {
        return $data
            ->table('forumwright_ai_connect_connections', ['user_id' => Data::DELETE])
            ->table(Calls::STEPS, ['user_id' => Data::DELETE])
            ->notAbout(__('ai-connect::admin.data.why_not_keys'), 'forumwright_ai_connect_keys')
            ->notAbout(__('ai-connect::admin.data.why_not_apps'), SignIn\Documents::TABLE)
            ->notAbout(__('ai-connect::admin.data.why_not_courses'), Courses\Choice::TABLE)
            ->inDownload(self::FILE, 'forumwright_ai_connect_connections', Calls::STEPS);
    }

    /**
     * What an app looked for, as it was kept: nobody but its member reads it.
     *
     * @return array<string, mixed>
     */
    public static function read(?string $what): array
    {
        try {
            $did = $what === null ? [] : json_decode(Crypt::decryptString($what), true);
        } catch (DecryptException) { // the site's key was changed since
            $did = [];
        }

        return is_array($did) ? $did : [];
    }

    public function boot(Application $app, Extension $extension): void
    {
        $app['events']->listen(ExportingAccount::class, function (ExportingAccount $export): void {
            $me = $export->user->id;
            $apps = Connection::query()->where('user_id', $me)->whereNotNull('ready_at')->orderBy('id')->get();
            if ($apps->isEmpty()) {
                return;
            }
            $steps = [];
            foreach (DB::table(Calls::STEPS)->where('user_id', $me)->orderBy('id')->lazyById(500) as $s) {
                $steps[] = ['app' => $apps->firstWhere('id', $s->connection_id)?->name, 'at' => (string) $s->asked_at, 'tool' => $s->tool, 'what' => self::read($s->what), 'refused' => $s->refused];
            }
            $export->zip->addFromString(self::FILE, json_encode([
                'apps' => $apps->map(fn (Connection $c): array => ['name' => $c->name, 'returns_to' => $c->host, 'may' => $c->may, 'connected' => $c->made_at->toIso8601String(), 'last_question' => $c->asked_at?->toIso8601String(), 'paused' => $c->paused_at?->toIso8601String(), 'disconnected' => $c->ended_at?->toIso8601String()])->all(),
                'what_they_did' => $steps,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        });
    }
}
