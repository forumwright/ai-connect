<?php

namespace Forumwright\AiConnect;

use Forumwright\AiConnect\SignIn\Keys;
use Illuminate\Support\Facades\DB;

/**
 * Apps that got their keys, and nothing they've sent since has reached us with one: mostly a server in front of the site that
 * takes the key out of each request. The keys were given out all the same, so without this the page would say "Connected".
 */
final class Quiet
{
    /** Seconds in which every new connection looks like that. */
    private const FIRST = 120;

    /**
     * What we know reaches back about a day: Tidy clears away keys that ran out.
     *
     * @param  list<int>|null  $among  these connections; null: any
     * @return list<int>
     */
    public static function connections(?array $among = null): array
    {
        $new = Connection::query()->select('id')->whereNotNull('ready_at')->where('ready_at', '<', now()->subSeconds(self::FIRST))->whereNull('ended_at')->whereNull('asked_at')->when($among !== null, fn ($q) => $q->whereIn('id', $among ?: [0]));

        // Only the app's own keys, which begin with the app. "Try it" makes one that doesn't, and that one coming through says nothing about it.
        return array_map(intval(...), DB::table('forumwright_ai_connect_keys')->where('kind', Keys::ACCESS)->where('details', 'like', '{"app":%')->whereIn('connection_id', $new)
            ->groupBy('connection_id')->havingRaw('count(used_at) = 0')->limit(100)->pluck('connection_id')->all());
    }
}
