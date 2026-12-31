<?php

namespace Forumwright\AiConnect\Reading;

use Forumwright\AiConnect\Tools\CantDo;
use Forumwright\Forum\PostAccess;
use Forumwright\Forum\Visible;
use Forumwright\Helper\Scrub;
use Forumwright\Helper\Setup;
use Forumwright\Helper\Thread;
use Forumwright\Members\Mutes;
use Forumwright\Members\Zones;
use Forumwright\Models\Post;
use Forumwright\Models\Reply;
use Forumwright\Models\User;
use Forumwright\Search\Filters;
use Forumwright\Search\Search;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Discussions and what's posted in groups. Lessons' questions aren't in it: they belong to their course. */
final class Discussions implements Source
{
    public const KIND = 'discussion';

    /** Looked through when it's about one member or the last days: what fits best may be further down. */
    private const DEEP = 200;

    /** Replies read for one page. */
    private const REPLIES = 60;

    /** Replies that others are compared with, the newest first: those that stay out, and those a quote may come from. */
    private const SILENT = 500;

    /** And their letters. When what stays out is longer, nothing can be compared with it, and every quote is left out. */
    private const COMPARED = 1_000_000;

    public function __construct(private readonly Search $search, private readonly Visible $visible, private readonly PostAccess $access, private readonly Mutes $mutes, private readonly Setup $setup, private readonly Zones $zones, private readonly KeptOut $kept) {}

    public function kind(): string
    {
        return self::KIND;
    }

    public function find(User $member, Wanted $wanted): array
    {
        $keys = $wanted->terms === [] ? $this->newest($member, $wanted) : $this->search->anyOf($wanted->words, $member, $wanted->narrow() || $this->kept->any() ? self::DEEP : $wanted->most * 4);
        [$posts, $replies] = $this->load($keys, $wanted);
        if ($wanted->terms !== [] && $wanted->narrow() && count($posts) + count($replies) < $wanted->most) {
            $keys = [...$keys, ...$this->everyWord($member, $wanted, $keys)];
            [$posts, $replies] = $this->load($keys, $wanted);
        }
        $picked = $taken = [];
        foreach ($keys as $key) {
            $words = $key[0] === 'p' ? $posts->get((int) substr($key, 1)) : $replies->get((int) substr($key, 1));
            $post = $words instanceof Reply ? $words->post : $words;
            if ($words !== null && $post !== null && ! isset($taken[$post->id]) && Thread::takesPart($words->author, $words, $this->setup)) {
                $picked[$key] = $words;
                $taken[$post->id] = true;
            }
            if (count($picked) === $wanted->most) {
                break;
            }
        }

        return array_values($this->hits($member, $picked, $wanted->terms, 380));
    }

    /**
     * What a member may read of discussions, as queries to go on with: nothing hidden (what waits for approval is, too), closed to them, muted, or in a place that's kept out.
     *
     * @return array{Builder<Post>, Builder<Reply>}
     */
    public function openTo(User $member): array
    {
        $posts = $this->kept->without($this->visible->for($member)['posts']);
        $replies = $this->visible->replies($member);

        return [$posts, $this->kept->any() ? $replies->whereIn('post_id', $this->kept->without(Post::query()->select('posts.id'))) : $replies];
    }

    /**
     * Only by those whose words may go to an app: takesPart(), as a question to the database.
     *
     * @template T of Post|Reply
     *
     * @param  Builder<T>  $of
     * @return Builder<T>
     */
    public function takingPart(Builder $of): Builder
    {
        return (clone $of)->whereNot($this->setup->get('outside') === true
            ? fn (Builder $q) => $q->whereNull('user_id')->orWhereIn('user_id', User::query()->select('id')->where('ai_posts', false))
            : self::staysOut(...));
    }

    /**
     * These, as somebody finds them. Whoever keeps their posts out of AI is only counted.
     *
     * @param  array{Builder<Post>, Builder<Reply>}  $open  from openTo()
     * @param  list<string>  $keys  "p12" a post, "r34" a reply
     * @return array{array<string, Hit>, int, list<string>} by key, how many stay out, and the keys of those past the first $most
     */
    public function passages(User $member, array $open, array $keys, int $letters, int $most): array
    {
        if ($keys === []) {
            return [[], 0, []];
        }
        [$posts, $replies] = $this->load($keys, new Wanted('', [], null, null, 1));
        $there = (clone $open[0])->whereIn('posts.id', $posts->keys()->all() ?: [0])->pluck('posts.id')->flip();
        $said = $replies->isEmpty() ? $replies->toBase() : (clone $open[1])->whereIn('id', $replies->keys()->all())->pluck('id')->flip();
        $picked = [];
        $silent = 0;
        foreach ($keys as $key) {
            $id = (int) substr($key, 1);
            $words = $key[0] === 'p' ? ($there->has($id) ? $posts->get($id) : null) : ($said->has($id) ? $replies->get($id) : null);
            if ($words === null || ($words instanceof Reply && $words->post === null)) {
                continue;
            }
            if (Thread::takesPart($words->author, $words, $this->setup)) {
                $picked[$key] = $words;
            } else {
                $silent++;
            }
        }

        $first = array_slice($picked, 0, $most);
        $hits = $this->hits($member, $first, [], $letters);

        return [$hits, $silent + count($first) - count($hits), array_keys(array_slice($picked, $most))];
    }

    /**
     * @param  array<string, Post|Reply>  $picked  with their authors, whose posts may be read
     * @param  list<string>  $terms
     * @return array<string, Hit>
     */
    private function hits(User $member, array $picked, array $terms, int $letters): array
    {
        $of = $texts = [];
        foreach ($picked as $words) {
            $post = $words instanceof Reply ? $words->post : $words;
            $of[$post->id] = $post;
            $texts[$post->id][$words instanceof Reply ? $words->id : 0] = self::own($words);
        }
        $texts = $this->withoutSilent($texts, $of);
        $out = [];
        foreach ($picked as $key => $words) {
            $post = $words instanceof Reply ? $words->post : $words;
            $text = $texts[$post->id][$words instanceof Reply ? $words->id : 0];
            if (trim(str_replace('[a quote that was left out]', '', $text)) === '' && self::own($words) !== '') {
                continue; // nothing of it is left to read
            }
            $out[$key] = new Hit(self::KIND.':'.$post->id, $this->short($post).($words instanceof Reply ? '#r'.$words->id : ''), $this->title($post),
                self::who($words->author).', '.$this->place($post), Plain::around($text, $terms, $letters), array_values(array_filter([
                    $this->day($words, $member), $post->replies_count > 0 ? trans_choice('ai-connect::said.replies', $post->replies_count, ['n' => $post->replies_count]) : null,
                    $post->solved_reply_id === null ? null : __($words instanceof Reply && $words->id === $post->solved_reply_id ? 'ai-connect::said.best' : 'ai-connect::said.solved'),
                ])));
        }

        return $out;
    }

    public function open(User $member, string $id, int $after, int $letters): ?Page
    {
        $post = Post::query()->with(['author.assignedRoles', 'tags', 'group'])->find((int) $id);
        if ($post === null || ! $this->reads($member, $post)) {
            return null;
        }
        if ($this->kept->has($post)) { // they may read it, so they may know why their app can't
            throw new CantDo('kept', ['page' => $this->short($post)]); // without its title, which is kept out, too
        }
        $muted = array_map(intval(...), $this->mutes->of($member)['person']);
        $replies = Reply::query()->where('post_id', $post->id)->whereNull('hidden_at')->whereNull('held_at')->where(fn ($q) => $q->whereNull('user_id')->orWhereNotIn('user_id', $muted))->with('author.assignedRoles');
        $here = clone $replies;
        $best = $after === 0 && $post->solved_reply_id !== null ? (clone $replies)->find($post->solved_reply_id) : null;
        $next = $replies->where('id', '>', $after)->orderBy('id')->limit(self::REPLIES + 1)->get();
        $more = $next->count() > self::REPLIES;
        $all = [...($after === 0 ? [$post] : []), ...($best === null ? [] : [$best]), ...$next->take(self::REPLIES)->reject(fn (Reply $r): bool => $r->id === $post->solved_reply_id && $best !== null)->all()];
        $texts = $this->texts($post, $all, $here);

        $parts = [];
        $left = $letters;
        $last = $after;
        $out = 0;
        foreach ($all as $words) {
            $key = $words instanceof Post ? 0 : $words->id;
            if (! isset($texts[$key])) {
                $out++;
            } else {
                $text = $texts[$key];
                $head = $this->head($words, $post, $member);
                $left -= mb_strlen($head) + 18; // the marks around it
                if (mb_strlen($text) > $left && $parts !== []) {
                    $more = true;
                    break;
                }
                if (mb_strlen($text) > $left) { // the first one always comes, cut if it has to be
                    $text = mb_substr($text, 0, max(200, $left)).' […]';
                }
                $left -= mb_strlen($text);
                $parts[] = [$head, $text];
            }
            if ($words instanceof Reply && $words->id !== $best?->id) {
                $last = $words->id;
            }
        }
        if ($out > 0) {
            $parts[] = ['', trans_choice('ai-connect::said.kept_out', $out, ['n' => $out])];
        }

        return new Page(self::KIND.':'.$post->id, $this->short($post), $this->title($post), $this->place($post), array_values(array_filter([
            trans_choice('ai-connect::said.replies', $post->replies_count, ['n' => $post->replies_count]), $post->solved_reply_id === null ? null : __('ai-connect::said.solved'),
            $post->locked_at === null ? null : __('ai-connect::said.locked'),
        ])), $parts, $more && $last > $after ? $last : null);
    }

    public function at(string $route, array $parameters): ?string
    {
        return in_array($route, ['forumwright.discussions.show', 'forumwright.posts.show'], true) ? self::KIND.':'.(int) strtok((string) ($parameters['post'] ?? ''), '-') : null;
    }

    public function names(User $member, array $ids): array
    {
        $out = [];
        foreach ($this->access->known($member, array_map(intval(...), $ids)) as $post) {
            $out[$post->id] = ['title' => $post->title ?: Str::limit(Plain::of($post->body), 60), 'url' => $post->url()];
        }

        return $out;
    }

    /** Whether it's there for them as something to read: the page's own rule, and nothing a moderator hid. */
    private function reads(User $member, Post $post): bool
    {
        return $post->hidden_at === null && ($post->group_id === null || ($post->group !== null && $post->group->course_id === null)) && $this->access->canRead($member, $post);
    }

    /**
     * What may be read of these, by reply (0: the first post), without what stays out of AI and without quotes of it.
     *
     * A quote may come from anywhere: another discussion, or far up in this one. Whoever said it first can't be asked, so it
     * stays only when somebody whose posts may be read said it in this discussion. The AI helper's own rule (Scrub).
     *
     * @param  list<Post|Reply>  $all
     * @param  Builder<Reply>  $here  what this member can read of the discussion
     * @return array<int, string>
     */
    private function texts(Post $post, array $all, Builder $here): array
    {
        $in = [];
        foreach ($all as $words) {
            if (Thread::takesPart($words->author, $words, $this->setup)) {
                $in[$words instanceof Post ? 0 : $words->id] = Marks::without(Plain::of($words->body));
            }
        }

        $until = max([0, ...array_keys($in)]); // nobody repeats what wasn't said yet
        $in = $this->withoutSilent([$post->id => $in], [$post->id => $post], $until)[$post->id];
        if (! str_contains("\n".implode("\n", $in), "\n> ")) {
            return $in;
        }
        $said = Thread::takesPart($post->author, $post, $this->setup) ? [-1 => (string) $post->title, 0 => Plain::of($post->body)] : [];
        $letters = 0;
        // As many replies back as what stays out is looked for, and never one of those: nothing of theirs may make a quote known.
        $before = $here->where('id', '<', $until)->setEagerLoads([])->orderByDesc('id')->limit(self::SILENT)->get(['id', 'body']);
        foreach ($before->except(Reply::query()->whereIn('id', $before->modelKeys())->where(self::staysOut(...))->pluck('id')->all()) as $r) {
            if (($letters += strlen((string) $r->body)) > self::COMPARED) {
                break;
            }
            $said[$r->id] = Plain::of($r->body);
        }

        $own = array_map(fn (string $t): string => (string) preg_replace('/^>.*$/m', '', $t), $said);
        $own[-2] = self::withoutAddresses(implode("\n", $own));

        return array_intersect_key(Scrub::without($in + $own, [], all: false), $in);
    }

    /**
     * Without what whoever keeps their posts out of AI said in the same discussion, repeated by somebody else: a quote, or six
     * words in a row in their own sentence. The AI helper's own rule (Scrub), and one question for all discussions at once.
     *
     * @param  array<int, array<int, string>>  $texts  discussion => reply (0: the first post) => text
     * @param  array<int, Post>  $posts  with their authors
     * @param  int|null  $until  only replies up to this one
     * @return array<int, array<int, string>>
     */
    private function withoutSilent(array $texts, array $posts, ?int $until = null): array
    {
        $silent = [];
        // So many of each discussion, not of all together: a busy one would take the place of the others.
        $newest = null;
        foreach (array_keys($texts) as $id) {
            $of = Reply::query()->select(['post_id', 'body'])->where('post_id', $id)->where(self::staysOut(...))
                ->when($until !== null, fn ($q) => $q->where('id', '<=', $until))->orderByDesc('id')->limit(self::SILENT)->toBase();
            $newest = $newest === null ? $of : $newest->unionAll($of);
        }
        foreach ($newest?->get() ?? [] as $r) {
            $silent[$r->post_id][] = (string) $r->body;
        }
        foreach ($posts as $id => $post) {
            if (! Thread::takesPart($post->author, $post, $this->setup)) {
                $silent[$id][] = '<p>'.e((string) $post->title).'</p>'.$post->body;
            }
        }
        foreach ($silent as $id => $bodies) {
            $texts[$id] = array_sum(array_map(strlen(...), $bodies)) > self::COMPARED
                ? array_map(fn (string $t): string => (string) preg_replace('/^> .*$/m', '> […]', $t), $texts[$id])
                : Scrub::without($texts[$id], array_merge($out = array_map(Plain::of(...), $bodies), array_filter(array_map(self::withoutAddresses(...), $out))), all: true);
        }

        return $texts;
    }

    /**
     * Replies that stay out of AI: whoever wrote them wants it so, has left, or wrote elsewhere.
     *
     * @param  Builder<Reply>  $q
     */
    private static function staysOut(Builder $q): void
    {
        $q->whereNull('user_id')->orWhereNotNull('via')->orWhereNotNull('fed_object')->orWhereIn('user_id', User::query()->select('id')->where('ai_posts', false));
    }

    /** What has a link in it, without the link's address: whoever selects a sentence to quote it doesn't get that. */
    private static function withoutAddresses(string $text): string
    {
        return implode("\n", preg_replace('~ \(https?://\S+\)~', '', preg_grep('~ \(https?://~', explode("\n", $text)) ?: []));
    }

    /**
     * @param  list<string>  $keys  "p12", "r34"
     * @return array{Collection<int, Post>, Collection<int, Reply>}
     */
    private function load(array $keys, Wanted $wanted): array
    {
        $ids = fn (string $kind): array => array_map(fn (string $k): int => (int) substr($k, 1), array_values(array_filter($keys, fn (string $k): bool => $k[0] === $kind))) ?: [0];
        $fits = fn (Post|Reply $w): bool => ($wanted->by === null || $w->user_id === $wanted->by) && ($wanted->when === null || $w->created_at?->gte($wanted->since()));
        $replies = Reply::query()->whereIn('id', $ids('r'))->get()->filter($fits)->keyBy('id');
        // The discussions of the replies come along, and everybody's author at once.
        $posts = Post::query()->whereIn('id', [...$ids('p'), ...$replies->pluck('post_id')->all()])->with(['tags', 'group'])->get()->keyBy('id')->reject(fn (Post $p): bool => $this->kept->has($p));
        $replies = $replies->whereIn('post_id', $posts->keys()->all());
        $people = User::query()->whereIn('id', $posts->pluck('user_id')->merge($replies->pluck('user_id'))->filter()->unique()->all())->get()->keyBy('id');
        $posts->each(fn (Post $p) => $p->setRelation('author', $people->get($p->user_id)));
        $replies->each(fn (Reply $r) => $r->setRelation('author', $people->get($r->user_id))->setRelation('post', $posts->get($r->post_id)));

        return [$posts->filter($fits), $replies];
    }

    /**
     * Without words: the newest, by a member or since a day.
     *
     * @return list<string>
     */
    private function newest(User $member, Wanted $wanted): array
    {
        $rows = [];
        [$posts, $replies] = $this->openTo($member);
        foreach (['p' => $posts, 'r' => $replies] as $kind => $query) {
            foreach ($query->when($wanted->by !== null, fn ($q) => $q->where($q->qualifyColumn('user_id'), $wanted->by))->when($wanted->when !== null, fn ($q) => $q->where($q->qualifyColumn('created_at'), '>=', $wanted->since()))
                ->orderByDesc($query->qualifyColumn('id'))->limit($wanted->most * 3)->get(['id', 'created_at']) as $row) {
                $rows[$kind.$row->id] = $row->created_at?->getTimestamp() ?? 0;
            }
        }
        arsort($rows);

        return array_keys($rows);
    }

    /**
     * The search page's own way, with its filters: every word has to be there. It says which discussion, and which reply is
     * looked up here.
     *
     * @param  list<string>  $have
     * @return list<string>
     */
    private function everyWord(User $member, Wanted $wanted, array $have): array
    {
        $found = $this->search->posts($wanted->words, $member, filters: new Filters(author: $wanted->by, when: $wanted->when));
        $ids = $found === null ? [] : collect($found->items())->pluck('id')->map(intval(...))->all();
        if ($ids === []) {
            return [];
        }
        $fits = fn (?string $text): int => count(array_filter($wanted->terms, fn (string $t): bool => mb_stripos((string) $text, $t) !== false));
        $best = [];
        foreach ($this->visible->replies($member)->whereIn('post_id', $ids)->when($wanted->by !== null, fn ($q) => $q->where('user_id', $wanted->by))->when($wanted->when !== null, fn ($q) => $q->where('created_at', '>=', $wanted->since()))
            ->orderByDesc('id')->limit(self::DEEP)->get(['id', 'post_id', 'search_text']) as $r) {
            $n = $fits($r->search_text);
            if ($n > ($best[$r->post_id][1] ?? 0)) {
                $best[$r->post_id] = ['r'.$r->id, $n];
            }
        }

        return array_values(array_diff([...array_map(fn (int $id): string => 'p'.$id, $ids), ...array_column($best, 0)], $have));
    }

    /** Only their own words: what they quote is somebody else's. */
    private static function own(Post|Reply $words): string
    {
        return trim((string) preg_replace('/^>.*$/m', '', Plain::of($words->body)));
    }

    /** A title belongs to whoever started it. */
    private function title(Post $post): string
    {
        return Thread::takesPart($post->author, $post, $this->setup) ? (string) ($post->title ?: Str::limit(self::own($post), 70)) : (string) __('ai-connect::said.title_kept_out');
    }

    private function place(Post $post): string
    {
        return $post->group_id === null ? (string) $post->primaryTag()?->name : (string) __('ai-connect::said.in_group', ['group' => $post->group?->name]);
    }

    private function head(Post|Reply $words, Post $post, User $member): string
    {
        return implode(' · ', array_filter([
            self::who($words->author), $this->zones->local($words->created_at ?? now(), $member)->format('Y-m-d H:i'),
            $words instanceof Reply ? 'r'.$words->id : null, $words instanceof Reply && $words->parent_id !== null ? __('ai-connect::said.answers', ['r' => 'r'.$words->parent_id]) : null,
            $words instanceof Reply && $words->id === $post->solved_reply_id ? __('ai-connect::said.best') : null,
            $words->score > 0 ? trans_choice('ai-connect::said.votes', $words->score, ['n' => $words->score]) : null,
        ]));
    }

    public static function who(?User $author): string
    {
        return $author === null || $author->anonymized_at !== null ? (string) __('ai-connect::said.somebody') : $author->display_name.' (@'.$author->handle.')';
    }

    private function day(Post|Reply $words, User $member): string
    {
        return $this->zones->local($words->created_at ?? now(), $member)->format('Y-m-d');
    }

    /** Without the title: shorter, and the page sends on to the whole one. */
    private function short(Post $post): string
    {
        return $post->isDiscussion() ? route('forumwright.discussions.show', $post->id) : route('forumwright.posts.show', ['group' => $post->group?->slug, 'post' => $post->id]);
    }
}
