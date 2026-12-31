<?php

namespace Forumwright\AiConnect\Tools;

use Forumwright\AiConnect\Asking;
use Forumwright\AiConnect\Reading\Hit;
use Forumwright\AiConnect\Reading\Library;
use Forumwright\AiConnect\Reading\Marks;
use Forumwright\AiConnect\Reading\Wanted;
use Forumwright\Members\Handle;
use Forumwright\Models\User;
use Forumwright\Search\AnyWord;
use Forumwright\Search\Filters;

/** "What did we say about …?" Its name and fetch's are the ones ChatGPT's research looks for. */
final class Search implements Tool
{
    private const MOST = 8;

    private const GUIDES = 3;

    public const LETTERS = 4000;

    public function __construct(private readonly Library $library) {}

    public function name(): string
    {
        return 'search';
    }

    public function title(): string
    {
        return __('ai-connect::said.tools.search.0');
    }

    public function about(): string
    {
        return __('ai-connect::said.tools.search.1');
    }

    public function takes(): array
    {
        return [
            'query' => Takes::text(__('ai-connect::said.takes.query'), 300),
            'in' => Takes::oneOf(['everything', 'discussions', 'guides'], __('ai-connect::said.takes.in')),
            'when' => Takes::oneOf(array_keys(Filters::WHEN), __('ai-connect::said.takes.when')),
            'by' => Takes::text(__('ai-connect::said.takes.by'), 60),
        ];
    }

    public function drafts(): bool
    {
        return false;
    }

    public function run(Asking $who, array $input): Answer
    {
        [$words, $in, $when] = [(string) $input['query'], $input['in'] ?? 'everything', $input['when']];
        $by = $this->member($who->member, $input['by']);
        $terms = AnyWord::terms($words);
        if ($terms === [] && $words !== '') {
            $terms = \Forumwright\Search\Search::terms($words); // only small words: better those than nothing
        }
        if ($terms === [] && $by === null && $when === null) {
            throw new CantDo('nothing');
        }
        $of = fn (string $kind, int $most): array => $this->library->get($kind)?->find($who->member, new Wanted($words, array_map(AnyWord::cut(...), $terms), $when, $by, $most)) ?? [];
        $guides = $in === 'discussions' ? [] : $of('guide', $in === 'guides' ? self::MOST : self::GUIDES);
        $hits = $in === 'guides' ? $guides : [...$guides, ...$of('discussion', self::MOST - count($guides))];

        $did = ['words' => $words, 'by' => $by === $who->member->id ? 'me' : $input['by'], 'when' => $when, 'n' => count($hits)];
        if ($hits === []) {
            return new Answer(__('ai-connect::said.none').($by === null && $when === null ? '' : ' '.__('ai-connect::said.none_narrow')), $did, ['results' => []]);
        }
        $marks = new Marks;
        $lines = [__('ai-connect::said.rule')];
        $left = self::LETTERS - 300;
        foreach ($hits as $i => $hit) {
            $line = ($i + 1).'. '.implode(' · ', [$hit->id, ...$hit->facts])."\n".$marks->around('“'.$hit->title.'” · '.$hit->by.' · '.$hit->url, $hit->passage);
            if (($left -= mb_strlen($line)) < 0 && $i > 0) {
                break;
            }
            $lines[] = $line;
        }

        return new Answer(implode("\n\n", $lines), $did, ['results' => array_map(fn (Hit $h): array => ['id' => $h->id, 'title' => Marks::plain($h->title), 'url' => $h->url], $hits)]);
    }

    /** By the @name, or by the name as people read it when only one has it. Somebody who isn't here is a sentence, not an empty list. */
    private function member(User $asking, ?string $said): ?int
    {
        if ($said === null) {
            return null;
        }
        $said = ltrim($said, '@');
        if (in_array(mb_strtolower($said), ['me', 'myself'], true)) {
            return $asking->id;
        }
        $shown = fn () => User::query()->active()->whereNotNull('email_verified_at');
        $id = $shown()->where('handle', Handle::normalize($said))->value('id');
        if ($id === null) {
            $named = $shown()->where('display_name', $said)->limit(2)->pluck('id');
            $id = $named->count() === 1 ? $named->first() : throw new CantDo($named->isEmpty() ? 'nobody' : 'several');
        }

        return (int) $id;
    }
}
