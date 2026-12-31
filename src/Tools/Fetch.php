<?php

namespace Forumwright\AiConnect\Tools;

use Forumwright\AiConnect\Asking;
use Forumwright\AiConnect\Reading\Library;
use Forumwright\AiConnect\Reading\Marks;

/** One thing, read completely: by its id from search, or by an address somebody pasted. */
final class Fetch implements Tool
{
    public const LETTERS = 12000;

    public function __construct(private readonly Library $library) {}

    public function name(): string
    {
        return 'fetch';
    }

    public function title(): string
    {
        return __('ai-connect::said.tools.fetch.0');
    }

    public function about(): string
    {
        return __('ai-connect::said.tools.fetch.1');
    }

    public function takes(): array
    {
        return ['id' => Takes::text(__('ai-connect::said.takes.id'), 500, needed: true), 'after' => Takes::number(__('ai-connect::said.takes.after'))];
    }

    public function drafts(): bool
    {
        return false;
    }

    public function run(Asking $who, array $input): Answer
    {
        $which = $this->library->which($input['id']) ?? throw new CantDo('find');
        [$source, $id] = $which;
        // What isn't there and what's closed to them get the same sentence.
        $page = $source->open($who->member, $id, (int) $input['after'], self::LETTERS - 1200) ?? throw new CantDo('find');
        $marks = new Marks;
        $lines = [__('ai-connect::said.rule'), implode(' · ', [$page->id, ...$page->facts])."\n".$marks->around('“'.$page->title.'” · '.$page->place.' · '.$page->url)];
        foreach ($page->parts as [$head, $text]) {
            $lines[] = $head === '' ? $text : $marks->around($head, $text === '' ? __('ai-connect::said.empty') : $text);
        }
        if ($page->after !== null) {
            $lines[] = __('ai-connect::said.more', ['id' => $page->id, 'after' => $page->after]);
        }
        $text = implode("\n\n", $lines);

        return new Answer($text, ['id' => $page->id], ['id' => $page->id, 'title' => Marks::plain($page->title), 'text' => $text, 'url' => $page->url]);
    }
}
