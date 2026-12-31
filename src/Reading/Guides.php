<?php

namespace Forumwright\AiConnect\Reading;

use Forumwright\AiConnect\Tools\CantDo;
use Forumwright\Helper\Finder;
use Forumwright\Knowledge\Articles;
use Forumwright\Members\Zones;
use Forumwright\Models\KbArticle;
use Forumwright\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** The guides: what the community's team wrote down. Found by their parts, so a place is the very step. */
final class Guides implements Source
{
    public const KIND = 'guide';

    public function __construct(private readonly Finder $finder, private readonly Articles $articles, private readonly Zones $zones, private readonly KeptOut $kept) {}

    public function kind(): string
    {
        return self::KIND;
    }

    public function find(User $member, Wanted $wanted): array
    {
        if ($wanted->by !== null || ($wanted->terms === [] && $wanted->when === null)) {
            return []; // a guide is the team's, not one person's
        }
        $since = $wanted->since();
        if ($wanted->terms === []) {
            return $this->there($member)->where('changed_at', '>=', $since)->latest('changed_at')->limit($wanted->most)->get()
                ->map(fn (KbArticle $a): Hit => new Hit(self::KIND.':'.$a->id, $this->short($a), $a->title, $this->section($a), Plain::around(Plain::of($a->summary ?: $a->body), [], 380), $this->facts($a, $member)))->all();
        }
        $found = $this->finder->guides($wanted->words, $member, [], $wanted->most);
        $articles = $this->there($member)->whereIn('id', array_column($found, 'id') ?: [0])->when($since !== null, fn ($q) => $q->where('changed_at', '>=', $since))->get()->keyBy('id');
        $out = [];
        foreach ($found as $passage) {
            $article = $articles->get($passage->id);
            if ($article === null || isset($out[$passage->id])) {
                continue;
            }
            // The part of the passage that has most of the words.
            $best = collect($passage->parts)->sortByDesc(fn (array $p): int => count(array_filter($wanted->terms, fn (string $t): bool => mb_stripos($p['heading'].' '.$p['text'], $t) !== false)))->first() ?? ['url' => '', 'heading' => '', 'text' => ''];
            $step = parse_url($best['url'], PHP_URL_FRAGMENT);
            $out[$passage->id] = new Hit(self::KIND.':'.$article->id, $this->short($article).(is_string($step) && $step !== '' ? '#'.$step : ''), $article->title, $this->section($article),
                ($best['heading'] === '' ? '' : $best['heading'].': ').Plain::around($best['text'], $wanted->terms, 380), $this->facts($article, $member));
        }

        return array_values($out);
    }

    public function open(User $member, string $id, int $after, int $letters): ?Page
    {
        $article = $this->articles->readable($member)->find((int) $id);
        if ($article === null) {
            return null;
        }
        if (in_array($article->section_id, $this->kept->ids('section'), true)) {
            throw new CantDo('kept', ['page' => $this->short($article)]); // without its title, which is kept out, too
        }
        $text = Marks::without(trim(((string) $article->summary === '' ? '' : $article->summary."\n\n").Plain::of($article->body)));
        [$part, $next] = self::cut($text, $after, $letters);

        return new Page(self::KIND.':'.$article->id, $this->short($article), $article->title, $this->section($article), $this->facts($article, $member), [[__('ai-connect::said.team'), $part]], $next);
    }

    public function at(string $route, array $parameters): ?string
    {
        return $route === 'forumwright.kb.article' ? self::KIND.':'.(int) strtok((string) ($parameters['article'] ?? ''), '-') : null;
    }

    public function names(User $member, array $ids): array
    {
        return $this->articles->readable($member)->whereIn('id', array_map(intval(...), $ids) ?: [0])->get(['id', 'title'])->mapWithKeys(fn (KbArticle $a): array => [(string) $a->id => ['title' => $a->title, 'url' => $a->url()]])->all();
    }

    /**
     * A long text in pieces that end where a paragraph does.
     *
     * @return array{string, int|null} the piece, and where the next one begins
     */
    public static function cut(string $text, int $after, int $letters): array
    {
        $rest = mb_substr($text, $after);
        if (mb_strlen($rest) <= $letters) {
            return [$rest, null];
        }
        $piece = mb_substr($rest, 0, $letters);
        $end = mb_strrpos($piece, "\n\n");
        $piece = $end === false || $end < $letters / 2 ? $piece : mb_substr($piece, 0, $end);

        return [$piece, $after + mb_strlen($piece)];
    }

    /**
     * What this member may read, without the sections that are kept out.
     *
     * @return Builder<KbArticle>
     */
    private function there(User $member): Builder
    {
        $out = $this->kept->ids('section');

        return $this->articles->readable($member)->when($out !== [], fn (Builder $q) => $q->whereNotIn('section_id', $out));
    }

    private function section(KbArticle $article): string
    {
        return (string) $this->articles->sections()->get($article->section_id)?->name;
    }

    /** @return list<string> */
    private function facts(KbArticle $article, User $member): array
    {
        $at = $article->changed_at ?? $article->published_at;

        return $at === null ? [] : [__('ai-connect::said.changed', ['day' => $this->zones->local($at, $member)->format('Y-m-d')])];
    }

    private function short(KbArticle $article): string
    {
        return route('forumwright.kb.article', $article->id);
    }
}
