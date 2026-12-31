<?php

namespace Forumwright\AiConnect\Tools;

use Carbon\CarbonImmutable;
use Forumwright\AiConnect\Asking;
use Forumwright\AiConnect\Calls;
use Forumwright\AiConnect\Reading\Discussions;
use Forumwright\AiConnect\Reading\Hit;
use Forumwright\AiConnect\Reading\Library;
use Forumwright\AiConnect\Reading\Marks;
use Forumwright\AiConnect\Reading\Wanted;
use Forumwright\Groups\GroupNews;
use Forumwright\Groups\Invites;
use Forumwright\Members\Zones;
use Forumwright\Models\Group;
use Forumwright\Models\MemberNotification;
use Forumwright\Models\Post;
use Forumwright\Models\Reply;
use Forumwright\Models\Tag;
use Forumwright\Models\User;
use Forumwright\Notifications\Inbox;
use Forumwright\Search\AnyWord;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * "What did I miss?", in one call. What's for them comes from their bell, everything anybody wrote comes through
 * Discussions: so closed places, people who stay out of AI and people they muted are left out by the same rules as ever.
 */
final class CatchUp implements Tool
{
    private const LETTERS = 6000;

    /** Shown at most: from the bell, of where they take part, of what nobody answered. And so far it looks for more, to say how many. */
    private const EACH = 10;

    private const PLACES = 6;

    private const OPEN = 3;

    private const BELL = 40;

    /** Days back at most: when nothing is said, and when somebody asks for more. */
    private const WEEK = 7;

    private const FAR = 90;

    /** Asked again so soon, an app means the same time as before. */
    private const SOON = 6 * 3600;

    /** The kinds of the bell that go along, and no others: nothing about money, messages, sign-in or somebody's team work. */
    private const WITH_WORDS = ['reply', 'reply_to_reply', 'mention', 'best_answer'];

    private const WITHOUT = ['follow', 'connect_request', 'connect_accept', GroupNews::KIND, Invites::KIND, 'course'];

    /** What a course's line in the bell may be about: nothing about what somebody paid. */
    private const COURSE = ['teach', 'teach_no', 'back', 'own', 'removed', 'deleted'];

    public function __construct(private readonly Inbox $inbox, private readonly Library $library, private readonly Zones $zones) {}

    public function name(): string
    {
        return 'catch_up';
    }

    public function title(): string
    {
        return __('ai-connect::said.tools.catch_up.0');
    }

    public function about(): string
    {
        return __('ai-connect::said.tools.catch_up.1');
    }

    public function takes(): array
    {
        return ['since' => Takes::day(__('ai-connect::said.takes.since'))];
    }

    public function drafts(): bool
    {
        return false;
    }

    public function run(Asking $who, array $input): Answer
    {
        $me = $who->member;
        $since = $this->since($who, $input['since']);
        $day = $this->zones->local($since, $me)->format('Y-m-d H:i');
        $marks = new Marks;
        $discussions = $this->library->discussions();
        $open = [$posts, $replies] = $discussions->openTo($me);

        $left = self::LETTERS - 900;
        [$for, $notFor, $many, $silent] = $this->forThem($me, $since, $discussions, $open, $marks);
        $for = $this->fit($for, $notFor, $left);
        // What didn't fit above has another chance here.
        [$in, $notIn, $manyIn] = $this->where($me, $since, $discussions, $open, array_filter(array_column($for, 1)), $marks);
        $in = $this->fit($in, $notIn, $left);
        [$waiting, $notWaiting] = $this->unanswered($me, $since, $discussions, $open, $marks);
        $waiting = $this->fit($waiting, $notWaiting, $left);
        $cut = count(array_filter($notFor, fn (?int $post): bool => $post === null || ! in_array($post, array_column($in, 1), true)));

        $new = (clone $posts)->where('posts.created_at', '>=', $since)->count();
        $answers = (clone $replies)->where('created_at', '>=', $since)->count();
        $did = ['since' => $since->toIso8601String(), 'n' => count($for) + count($in) + count($waiting)];
        if ($did['n'] + $cut + $silent + $new + $answers === 0) {
            return new Answer(__('ai-connect::said.missed.nothing', ['day' => $day]), $did);
        }

        $rest = trans_choice('ai-connect::said.missed.posts', $new, ['n' => $new]).', '.trans_choice('ai-connect::said.missed.replies', $answers, ['n' => $answers]);
        $tags = (clone $posts)->where('posts.created_at', '>=', $since)->whereNotNull('main_tag_id')->groupBy('main_tag_id')->orderByRaw('count(*) desc')->limit(3)->pluck('main_tag_id')->all();
        $names = $tags === [] ? [] : Tag::query()->whereIn('id', $tags)->pluck('name', 'id')->all();
        $lines = [__('ai-connect::said.missed.since', ['day' => $day]).' '.__('ai-connect::said.rule')];
        $page = route('forumwright.notifications');
        foreach (['for' => [$for, $cut, $many], 'in' => [$in, count(array_diff($notIn, $notFor)), $manyIn], 'open' => [$waiting, count($notWaiting), false]] as $what => [$items, $not, $least]) {
            $parts = array_column($items, 0);
            if ($not > 0) { // never lost without a word, or the app says "ten people answered you"
                $parts[] = $least ? __('ai-connect::said.least', ['n' => $not]) : trans_choice('ai-connect::said.cut', $not, ['n' => $not]);
            }
            if ($what === 'for' && $silent > 0) {
                $parts[] = trans_choice('ai-connect::said.missed.kept_out', $silent, ['n' => $silent]);
            }
            if ($what === 'for' && $not + $silent > 0) {
                $parts[] = __('ai-connect::said.missed.page', ['page' => $page]);
            }
            if ($parts !== []) {
                $lines[] = __('ai-connect::said.missed.'.$what)."\n".implode("\n\n", $parts);
            }
        }
        $lines[] = __('ai-connect::said.missed.rest')."\n".$rest.($names === [] ? '' : ', '.__('ai-connect::said.missed.where')."\n".$marks->around(implode(', ', array_map(fn (int $id): string => (string) ($names[$id] ?? ''), $tags))));

        return new Answer(implode("\n\n", $lines), $did);
    }

    /**
     * As many as there's room for. The others go to those that aren't shown.
     *
     * @param  list<array{string, int|null}>  $items  a line, and the discussion it's about
     * @param  list<int|null>  $not
     * @return list<array{string, int|null}>
     */
    private function fit(array $items, array &$not, int &$left): array
    {
        $in = [];
        foreach ($items as $n => $item) {
            if (($left -= mb_strlen($item[0]) + 2) < 0) {
                $not = [...array_column(array_slice($items, $n), 1), ...$not];
                break;
            }
            $in[] = $item;
        }

        return $in;
    }

    /** The day that was asked for, else since this app last asked, a week at most. */
    private function since(Asking $who, ?CarbonImmutable $said): CarbonImmutable
    {
        $now = CarbonImmutable::now();
        if ($said !== null) {
            $from = CarbonImmutable::parse($said->format('Y-m-d').' 00:00', $this->zones->of($who->member))->utc();

            return $from->isFuture() ? throw new CantDo('future') : $from->max($now->subDays(self::FAR));
        }
        $last = DB::table(Calls::STEPS)->where('connection_id', $who->connection->id)->where('tool', $this->name())->whereNull('refused')->where('asked_at', '<=', $now->subSeconds(self::SOON))->max('asked_at');

        return CarbonImmutable::parse($last ?? $now->subDays(self::WEEK))->max($now->subDays(self::WEEK));
    }

    /**
     * From their bell. Inbox says which of it is still there for them; the words come from Discussions.
     *
     * @param  array{Builder<Post>, Builder<Reply>}  $open
     * @return array{list<array{string, int|null}>, list<int|null>, bool, int} lines with their discussion, the discussions of those past the first ten, whether there may be more, and how many are by somebody who stays out
     */
    private function forThem(User $me, CarbonImmutable $since, Discussions $discussions, array $open, Marks $marks): array
    {
        $rows = MemberNotification::query()->where('user_id', $me->id)->where('updated_at', '>=', $since)->whereIn('kind', [...self::WITH_WORDS, ...self::WITHOUT])->orderByDesc('updated_at')->orderByDesc('id')->limit(self::BELL)->get();
        $many = $rows->count() === self::BELL;
        $rows = $rows->reject(fn (MemberNotification $n): bool => $n->kind === 'course' && ! in_array(Str::after((string) $n->detail, ':'), self::COURSE, true));
        $shown = $rows->isEmpty() ? [] : $this->inbox->present($me, $rows);
        // In a discussion of theirs the bell only says that there are answers: the newest one is what they want to read.
        $own = array_values(array_unique(array_map(fn (array $i): int => (int) $i['row']->post_id, array_filter($shown, fn (array $i): bool => $i['row']->kind === 'reply'))));
        $newest = fn (Builder $of, array $in): array => $in === [] ? [] : (clone $of)->whereIn('post_id', $in)->where('created_at', '>=', $since)->where('user_id', '!=', $me->id)->groupBy('post_id')->selectRaw('post_id, max(id) as newest')->pluck('newest', 'post_id')->all();
        $answer = $newest($discussions->takingPart($open[1]), $own);
        $answer += $newest($open[1], array_values(array_diff($own, array_keys($answer)))); // only by somebody who stays out: counted below
        $keys = [];
        foreach ($shown as $n => ['row' => $row]) {
            $keys[$n] = match (true) {
                ! in_array($row->kind, self::WITH_WORDS, true) => null,
                $row->kind === 'reply' => isset($answer[$row->post_id]) ? 'r'.$answer[$row->post_id] : '',
                default => $row->reply_id !== null ? 'r'.$row->reply_id : 'p'.$row->post_id,
            };
        }
        [$hits, $silent, $past] = $discussions->passages($me, $open, array_values(array_unique(array_filter($keys))), 240, self::EACH);
        $answered = $this->answeredSince($me, $hits);
        // An invitation without the words that came with it: those are from one person to another.
        $invites = array_map(fn (array $i): int => (int) $i['row']->detail, array_filter($shown, fn (array $i): bool => $i['row']->kind === Invites::KIND));
        $groups = $invites === [] ? [] : Group::query()->whereIn('id', $invites)->pluck('name', 'id')->all();
        $out = $not = $said = [];
        foreach ($shown as $n => $item) {
            $row = $item['row'];
            $what = __('ai-connect::said.missed.kinds.'.$row->kind);
            if ($keys[$n] === null) {
                $text = $row->kind === Invites::KIND ? __('forumwright::notifications.group_invite', ['names' => $item['actor']->display_name ?? __('forumwright::notifications.someone'), 'group' => $groups[(int) $row->detail] ?? '']) : $item['text'];
                $out[] = ['- '.$what."\n".$marks->around($text.' · '.$item['url']), null];
            } elseif (isset($said[$keys[$n]])) {
                continue; // somebody who answers and mentions them is one line
            } elseif (in_array($keys[$n], $past, true)) {
                $said[$keys[$n]] = true;
                $not[] = (int) $row->post_id;
            } elseif (isset($hits[$keys[$n]])) {
                $said[$keys[$n]] = true;
                $more = $row->kind === 'reply' && $row->count > 1 ? ' '.trans_choice('ai-connect::said.missed.others', $row->count - 1, ['n' => $row->count - 1]) : '';
                $out[] = [$this->line($hits[$keys[$n]], $what.$more, $marks, $row->kind !== 'best_answer' && in_array($keys[$n], $answered, true)), (int) $row->post_id];
            }
        }

        return [array_slice($out, 0, self::EACH), [...array_column(array_slice($out, self::EACH), 1), ...$not], $many, $silent];
    }

    /**
     * Discussions they started or wrote in, with something new by somebody else.
     *
     * @param  array{Builder<Post>, Builder<Reply>}  $open
     * @param  array<int>  $told
     * @return array{list<array{string, int|null}>, list<int|null>, bool} as in forThem()
     */
    private function where(User $me, CarbonImmutable $since, Discussions $discussions, array $open, array $told, Marks $marks): array
    {
        $ids = (clone $open[0])->where('posts.last_reply_at', '>=', $since)->whereNotIn('posts.id', $told ?: [0])
            ->where(fn ($q) => $q->where('posts.user_id', $me->id)->orWhereIn('posts.id', Reply::query()->select('post_id')->where('user_id', $me->id)))
            ->orderByDesc('posts.last_reply_at')->limit(self::BELL)->pluck('posts.id')->all();
        if ($ids === []) {
            return [[], [], false];
        }
        $new = $discussions->takingPart($open[1])->whereIn('post_id', $ids)->where('created_at', '>=', $since)->where('user_id', '!=', $me->id)->groupBy('post_id')->selectRaw('post_id, count(*) as many, max(id) as newest')->toBase()->get()->keyBy('post_id');
        $there = array_values(array_filter($ids, fn (int $id): bool => $new->has($id)));
        [$hits, , $past] = $discussions->passages($me, $open, array_map(fn (int $id): string => 'r'.$new[$id]->newest, $there), 160, self::PLACES);
        $answered = $this->answeredSince($me, $hits);
        $out = $not = [];
        foreach ($there as $id) {
            $r = $new[$id];
            if (isset($hits['r'.$r->newest])) {
                $out[] = [$this->line($hits['r'.$r->newest], trans_choice('ai-connect::said.missed.new', (int) $r->many, ['n' => (int) $r->many]), $marks, in_array('r'.$r->newest, $answered, true)), $id];
            } elseif (in_array('r'.$r->newest, $past, true)) {
                $not[] = $id;
            }
        }

        return [$out, $not, count($ids) === self::BELL];
    }

    /**
     * Discussions nobody has answered, and whether this member once wrote about something like it.
     *
     * @param  array{Builder<Post>, Builder<Reply>}  $open
     * @return array{list<array{string, int|null}>, list<int|null>} as in forThem()
     */
    private function unanswered(User $me, CarbonImmutable $since, Discussions $discussions, array $open, Marks $marks): array
    {
        $all = $discussions->takingPart($open[0])->where('posts.kind', Post::THREAD)->where('posts.created_at', '>=', $since)->where('posts.replies_count', 0)->where('posts.user_id', '!=', $me->id);
        $ids = (clone $all)->orderByDesc('posts.id')->limit(self::OPEN)->pluck('posts.id')->all();
        [$hits] = $discussions->passages($me, $open, array_map(fn (int $id): string => 'p'.$id, $ids), 200, self::OPEN);
        if ($hits === []) {
            return [[], []];
        }
        $more = count($ids) === self::OPEN ? $all->count() - self::OPEN : 0;
        $terms = array_map(fn (Hit $h): array => array_map(AnyWord::cut(...), AnyWord::terms($h->title)), $hits);
        $every = array_values(array_unique(array_merge(...array_values($terms))));
        $mine = $every === [] ? [] : $discussions->find($me, new Wanted(implode(' ', array_map(fn (Hit $h): string => $h->title, $hits)), $every, null, $me->id, 6));
        $out = [];
        foreach ($hits as $key => $hit) {
            // Two words in common, so that "a question about film" isn't like every other question about film.
            $like = array_values(array_filter($mine, fn (Hit $m): bool => count(array_filter($terms[$key], fn (string $t): bool => mb_stripos($m->title.' '.$m->passage, $t) !== false)) > 1))[0] ?? null;
            $out[] = [$this->line($hit, '', $marks).($like === null ? '' : "\n".__('ai-connect::said.missed.before', ['id' => $like->id])."\n".$marks->around('“'.$like->title.'”')), null];
        }

        return [$out, array_fill(0, max(0, $more), null)];
    }

    /**
     * Which of these the member has written after, in the same discussion: that's nothing they missed.
     *
     * @param  array<string, Hit>  $hits
     * @return list<string> their keys
     */
    private function answeredSince(User $me, array $hits): array
    {
        $post = array_map(fn (Hit $h): int => (int) substr($h->id, strlen(Discussions::KIND) + 1), $hits);
        $last = $post === [] ? [] : Reply::query()->where('user_id', $me->id)->whereNull('hidden_at')->whereIn('post_id', array_unique($post))->groupBy('post_id')->selectRaw('post_id, max(id) as last')->pluck('last', 'post_id')->all();

        return array_values(array_filter(array_keys($hits), fn (string $key): bool => ($last[$post[$key]] ?? 0) > ($key[0] === 'r' ? (int) substr($key, 1) : 0)));
    }

    private function line(Hit $hit, string $what, Marks $marks, bool $answered = false): string
    {
        return '- '.implode(' · ', array_filter([$what, $answered ? __('ai-connect::said.missed.answered') : null, $hit->id, ...$hit->facts]))."\n".$marks->around('“'.$hit->title.'” · '.$hit->by.' · '.$hit->url, $hit->passage);
    }
}
