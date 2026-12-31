<?php

namespace Forumwright\AiConnect;

use Illuminate\Support\Facades\DB;

/** Once a day: what's over goes. */
final class Tidy
{
    /** Days a member can read what their assistant did. */
    public const DAYS = 30;

    public function __invoke(): void
    {
        SignIn\SiteKey::since(); // also when no app asks: else a mistake from weeks ago would count into the next one
        DB::table('forumwright_ai_connect_keys')->where(fn ($q) => $q->where('expires_at', '<', now()->subDay())->orWhereNotIn('connection_id', Connection::query()->select('id')))->delete();
        DB::table(SignIn\Documents::TABLE)->where(fn ($q) => $q->where('looked_at', '<', now()->subDays(self::DAYS))->orWhere(fn ($q) => $q->whereNull('looked_at')->where('asked_at', '<', now()->subDay())))->delete();
        DB::table(Calls::STEPS)->where('asked_at', '<', now()->subDays(self::DAYS))->delete();
        // 60 days without renewing: its last key is over, so it is, too. Its member shouldn't read "Connected".
        Connection::query()->whereNotNull('ready_at')->whereNull('ended_at')
            ->whereNotIn('id', DB::table('forumwright_ai_connect_keys')->select('connection_id')->where('kind', SignIn\Keys::REFRESH)->where('expires_at', '>', now()))->update(['ended_at' => now()]);
        // Never fetched its key, or over and without anything left to read.
        $old = Connection::query()->where(fn ($q) => $q->where(fn ($q) => $q->whereNull('ready_at')->where('made_at', '<', now()->subDay()))
            ->orWhere(fn ($q) => $q->where('ended_at', '<', now()->subDay())->whereNotIn('id', DB::table(Calls::STEPS)->select('connection_id')->distinct())))->pluck('id')->all();
        foreach (array_chunk($old, 500) as $ids) {
            DB::table('forumwright_ai_connect_keys')->whereIn('connection_id', $ids)->delete();
            Connection::query()->whereIn('id', $ids)->delete();
        }
    }
}
