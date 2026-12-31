<?php

namespace Forumwright\AiConnect\Pages;

use Forumwright\AiConnect\Allowed;
use Forumwright\AiConnect\Calls;
use Forumwright\AiConnect\Connection;
use Forumwright\AiConnect\MembersData;
use Forumwright\AiConnect\Quiet;
use Forumwright\AiConnect\Reading\Library;
use Forumwright\AiConnect\SignIn\Keys;
use Forumwright\AiConnect\SignIn\Ways;
use Forumwright\Members\Zones;
use Forumwright\Models\User;
use Forumwright\Settings\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Settings → AI Connect: connecting, what they may do, and what they did. Everything here is about whoever is signed in. */
final class OwnController
{
    private const EACH = 30;

    public function show(Request $request, Allowed $allowed, Library $library, Settings $settings): View
    {
        $me = $this->me($request);
        $before = $request->integer('before');
        $rows = DB::table(Calls::STEPS)->where('user_id', $me->id)->when($before > 0, fn ($q) => $q->where('id', '<', $before))->orderByDesc('id')->limit(self::EACH + 1)->get();
        $site = (string) $settings->get('site.name', config('app.name'));

        $apps = Connection::of($me)->get();

        return view('ai-connect::own', [
            'me' => $me, 'site' => $site, 'apps' => $apps, 'quiet' => Quiet::connections($apps->modelKeys()), 'may' => $allowed->mayConnect($me),
            'week' => DB::table(Calls::STEPS)->where('user_id', $me->id)->where('asked_at', '>=', now()->subWeek())->whereNull('refused')->count(),
            'days' => $this->lines($me, $rows->take(self::EACH), $library), 'older' => $rows->count() > self::EACH ? (int) $rows[self::EACH - 1]->id : null,
            'server' => Ways::server(),
            'claude' => 'https://claude.ai/customize/connectors?'.http_build_query(['modal' => 'add-custom-connector', 'connectorName' => $site, 'connectorUrl' => Ways::server()], encoding_type: PHP_QUERY_RFC3986),
        ]);
    }

    /**
     * Whether AI may read what they post: everybody's, also of those who never connect anything. Core shows this switch only
     * where there's an AI helper; it's the same one.
     */
    public function myPosts(Request $request): RedirectResponse
    {
        $this->me($request)->forceFill(['ai_posts' => $request->boolean('on')])->save();

        return $this->said(__('ai-connect::page.my_posts.'.($request->boolean('on') ? 'on_done' : 'off_done')));
    }

    public function pause(Request $request, int $id): RedirectResponse
    {
        $c = $this->mine($request, $id);
        $c->forceFill(['paused_at' => $request->boolean('on') ? null : now()])->save();

        return $this->said(__('ai-connect::page.'.($c->paused_at === null ? 'on_done' : 'paused_done'), ['app' => $c->name]));
    }

    public function disconnect(Request $request, int $id): RedirectResponse
    {
        $c = $this->mine($request, $id);
        $c->end();

        return $this->said(__('ai-connect::page.disconnected', ['app' => $c->name]));
    }

    /**
     * "Try it" goes the app's own way, from the member's browser: with a key for one minute, through the web server and
     * everything in front of it. So it also finds a host that takes the key away.
     */
    public function tryIt(Request $request, int $id): JsonResponse
    {
        $mine = $this->mine($request, $id)->id;

        return response()->json(['at' => route('ai-connect.server'), 'key' => Keys::make($mine, Keys::ACCESS, Keys::site($mine), seconds: 60)], 200, ['Cache-Control' => 'no-store']);
    }

    /**
     * What it did, as sentences, by day. Titles are looked up now: what's gone or closed to them since has none.
     *
     * @param  Collection<int, \stdClass>  $rows
     * @return array<string, list<array{icon: string, text: string, url: string|null, at: string, more: string|null, no: bool}>>
     */
    private function lines(User $me, Collection $rows, Library $library): array
    {
        $what = $rows->map(fn (\stdClass $r): array => MembersData::read($r->what));
        $names = $library->names($me, $what->pluck('id')->filter()->values()->all());
        $days = [];
        foreach ($rows as $i => $r) {
            $did = $what[$i];
            $name = $names[$did['id'] ?? ''] ?? null;
            $t = fn (string $key, array $with = []): string => (string) __('ai-connect::page.did.'.$key, $with);
            [$icon, $text] = match (true) {
                $r->tool === 'search' => ['search', $t(match (true) {
                    ($did['by'] ?? '') === 'me' => ($did['words'] ?? '') === '' ? 'search_mine' : 'search_mine_words',
                    ($did['words'] ?? '') !== '' && isset($did['by']) => 'search_by_words',
                    ($did['words'] ?? '') !== '' => 'search',
                    isset($did['by']) => 'search_by',
                    default => 'search_new',
                }, ['words' => $did['words'] ?? '', 'by' => $did['by'] ?? ''])],
                $r->tool === 'fetch' => ['book', $r->refused !== null ? $t('fetch_no') : ($name === null ? $t('fetch_gone') : $t('fetch', ['title' => $name['title']]))],
                $r->tool === 'catch_up' => ['bell', $t('catch_up', ['day' => isset($did['since']) ? (Zones::reader($did['since']) ?? Carbon::now())->isoFormat('dddd, LL') : ''])],
                $r->tool === 'my_courses' => ['book', $t('my_courses')],
                $r->tool === 'about_community' => ['globe', $t('about_community')],
                default => ['ai-connect:plug', $t('other', ['tool' => $r->tool])],
            };
            if ($r->refused !== null && $r->tool !== 'fetch') {
                $text = $t('refused.'.(in_array($r->refused, ['paused', 'right', 'reads', 'many', 'broke', 'paid', 'kept'], true) ? $r->refused : 'other'));
            }
            $at = Zones::reader($r->asked_at) ?? Carbon::now();
            $day = match (true) {
                $at->isToday() => $t('today'),
                $at->isYesterday() => $t('yesterday'),
                default => $at->isoFormat('dddd, LL'),
            };
            $days[$day][] = ['icon' => $r->refused === null ? $icon : 'close', 'text' => $text, 'url' => $r->refused === null ? $name['url'] ?? null : null, 'at' => $at->isoFormat('LT'),
                'more' => $r->tool === 'search' && $r->refused === null ? trans_choice('ai-connect::page.did.n', (int) ($did['n'] ?? 0), ['n' => (int) ($did['n'] ?? 0)]) : null, 'no' => $r->refused !== null];
        }

        return $days;
    }

    private function said(string $words): RedirectResponse
    {
        return redirect()->route('ai-connect.own')->with('status', $words);
    }

    private function mine(Request $request, int $id): Connection
    {
        return Connection::of($this->me($request))->findOrFail($id);
    }

    private function me(Request $request): User
    {
        $me = $request->user();
        abort_unless($me instanceof User, 403);

        return $me;
    }
}
