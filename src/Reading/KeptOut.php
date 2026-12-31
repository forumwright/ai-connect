<?php

namespace Forumwright\AiConnect\Reading;

use Forumwright\Forum\TagAccess;
use Forumwright\Knowledge\Articles;
use Forumwright\Models\KbSection;
use Forumwright\Models\Post;
use Forumwright\Models\Tag;
use Forumwright\Settings\Settings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/** Places the owner keeps out of everybody's AI apps: topics and guide sections with all that's below them, and groups. */
final class KeptOut
{
    public const KEY = 'forumwright-ai-connect.kept_out';

    public const KINDS = ['tag', 'group', 'section'];

    public function __construct(private readonly Settings $settings, private readonly TagAccess $tags, private readonly Articles $articles) {}

    /** @return list<int> as the owner chose them */
    public function chosen(string $kind): array
    {
        $all = $this->settings->get(self::KEY);

        return array_values(array_map(intval(...), (array) ((is_array($all) ? $all : [])[$kind] ?? [])));
    }

    public function set(string $kind, int $id, bool $out): void
    {
        // One after the other, and from what stands there now: else two of the team at the same moment lose one of their places.
        Cache::lock('forumwright-ai-connect-kept-out', 10)->block(5, function () use ($kind, $id, $out): void {
            $this->settings->flush();
            $all = array_combine(self::KINDS, array_map($this->chosen(...), self::KINDS));
            $all[$kind] = $out ? array_values(array_unique([...$all[$kind], $id])) : array_values(array_diff($all[$kind], [$id]));
            $this->settings->set(self::KEY, $all);
        });
    }

    /** @return list<int> with everything below them */
    public function ids(string $kind): array
    {
        $chosen = $this->chosen($kind);
        if ($chosen === [] || $kind === 'group') {
            return $chosen;
        }
        $up = $kind === 'tag'
            ? $this->tags->all()->map(fn (Tag $t): ?int => $t->parent_id)->all()
            : $this->articles->sections()->mapWithKeys(fn (KbSection $s): array => [$s->id => $s->parent_id])->all();
        $out = $chosen;
        foreach (array_keys($up) as $id) {
            for ($at = $id, $n = 0; $at !== null && $n < 20; $at = $up[$at] ?? null, $n++) {
                if (in_array((int) $at, $chosen, true)) {
                    $out[] = (int) $id;
                    break;
                }
            }
        }

        return array_values(array_unique($out));
    }

    public function has(Post $post): bool
    {
        $tags = $this->ids('tag');

        return ($post->group_id !== null && in_array($post->group_id, $this->chosen('group'), true))
            || ($tags !== [] && (in_array($post->main_tag_id, $tags, true) || $post->tags->pluck('id')->intersect($tags)->isNotEmpty()));
    }

    /**
     * @param  Builder<Post>  $posts
     * @return Builder<Post>
     */
    public function without(Builder $posts): Builder
    {
        [$groups, $tags] = [$this->chosen('group'), $this->ids('tag')];

        return $posts->when($groups !== [], fn (Builder $q) => $q->where(fn (Builder $q) => $q->whereNull('posts.group_id')->orWhereNotIn('posts.group_id', $groups)))
            ->when($tags !== [], fn (Builder $q) => $q->where(fn (Builder $q) => $q->whereNull('posts.main_tag_id')->orWhereNotIn('posts.main_tag_id', $tags))
                ->whereDoesntHave('tags', fn (Builder $q) => $q->whereIn('tags.id', $tags)));
    }

    public function any(): bool
    {
        return $this->chosen('group') !== [] || $this->chosen('tag') !== [];
    }
}
