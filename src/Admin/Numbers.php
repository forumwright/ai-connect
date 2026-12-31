<?php

namespace Forumwright\AiConnect\Admin;

use Forumwright\AiConnect\Calls;
use Forumwright\AiConnect\Connection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** What the owner sees of it: numbers, and never who asked or what. */
final class Numbers
{
    private const DAYS = 7;

    /** Refusals that say something about the site. The others are an app that asked in a way that doesn't work. */
    private const WHY = ['broke', 'many', 'right', 'paused', 'reads', 'paid', 'kept'];

    /** @return array{members: int, asked: int, ms: int|null, apps: array{claude: int, chatgpt: int, others: int}, refused: array<string, int>, web: Carbon|null} */
    public function look(): array
    {
        $since = now()->subDays(self::DAYS);
        $there = Connection::query()->whereNotNull('ready_at')->whereNull('ended_at');
        $by = (clone $there)->groupBy('app')->toBase()->selectRaw('app, count(distinct user_id) as n')->pluck('n', 'app');
        $asked = DB::table(Calls::STEPS)->where('asked_at', '>=', $since)->whereNull('refused')->selectRaw('count(*) as n, avg(ms) as ms')->first();
        $refused = ['other' => 0];
        foreach (DB::table(Calls::STEPS)->where('asked_at', '>=', $since)->whereNotNull('refused')->groupBy('refused')->selectRaw('refused, count(*) as n')->pluck('n', 'refused') as $why => $n) {
            $key = in_array($why, self::WHY, true) ? $why : 'other';
            $refused[$key] = ($refused[$key] ?? 0) + (int) $n;
        }
        arsort($refused);
        // From an app on the web, not on somebody's computer: those come through a firewall from elsewhere.
        $web = Connection::query()->where('host', '!=', 'localhost')->max('asked_at');
        $claude = (int) ($by['claude'] ?? 0) + (int) ($by['claude-code'] ?? 0);

        return ['members' => (clone $there)->distinct()->count('user_id'), 'asked' => (int) $asked->n, 'ms' => $asked->ms === null ? null : (int) round((float) $asked->ms),
            'apps' => ['claude' => $claude, 'chatgpt' => (int) ($by['chatgpt'] ?? 0), 'others' => (int) $by->sum() - $claude - (int) ($by['chatgpt'] ?? 0)],
            'refused' => array_filter($refused), 'web' => $web === null ? null : Carbon::parse($web)];
    }
}
