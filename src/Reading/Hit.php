<?php

namespace Forumwright\AiConnect\Reading;

/** A place that fits. */
final readonly class Hit
{
    /**
     * @param  string  $id  what fetch takes: "discussion:12"
     * @param  string  $url  as short as it gets
     * @param  string  $title  somebody's words
     * @param  string  $by  who wrote the passage: their words, too
     * @param  list<string>  $facts  ours: a date, how many replies
     */
    public function __construct(public string $id, public string $url, public string $title, public string $by, public string $passage, public array $facts = []) {}
}
