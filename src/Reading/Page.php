<?php

namespace Forumwright\AiConnect\Reading;

/** One thing, read. */
final readonly class Page
{
    /**
     * @param  string  $title  somebody's words, and so is $place: the group's or the section's name
     * @param  list<string>  $facts  ours
     * @param  list<array{0: string, 1: string}>  $parts  who and when, and their words. Without a who it's a sentence of ours
     * @param  int|null  $after  there's more: ask again with this
     */
    public function __construct(public string $id, public string $url, public string $title, public string $place, public array $facts, public array $parts, public ?int $after = null) {}
}
