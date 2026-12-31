<?php

namespace Forumwright\AiConnect\Tools;

/** What an app gets: a text, once. */
final readonly class Answer
{
    /**
     * @param  string  $text  what the member's app reads. Members' words only between marks (Reading\Marks)
     * @param  array<string, mixed>  $did  for "What my assistant did": numbers and what was looked for, never somebody's words
     * @param  array<string, mixed>  $data  the same as data, for apps that need it: ids, titles and addresses, nothing else
     */
    public function __construct(public string $text, public array $did = [], public array $data = []) {}
}
