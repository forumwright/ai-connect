<?php

namespace Forumwright\AiConnect\Reading;

use Forumwright\Search\Filters;
use Illuminate\Support\Carbon;

/** What somebody's app looks for. */
final readonly class Wanted
{
    /**
     * @param  string  $words  as they were asked. Empty: the newest of whoever, or since when
     * @param  list<string>  $terms  the words of it worth looking for
     * @param  string|null  $when  day | week | month | year
     * @param  int|null  $by  only what this member wrote
     */
    public function __construct(public string $words, public array $terms, public ?string $when, public ?int $by, public int $most) {}

    public function since(): ?Carbon
    {
        return $this->when === null ? null : now()->subDays(Filters::WHEN[$this->when]);
    }

    /** Whether it asks for more than words: then there may be few, and they have to be looked for apart. */
    public function narrow(): bool
    {
        return $this->when !== null || $this->by !== null;
    }
}
