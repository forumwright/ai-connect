<?php

namespace Forumwright\AiConnect\Reading;

use Forumwright\Models\User;

/**
 * A kind of thing apps can find and read. Whoever writes one answers for one member at a time and asks the same classes as
 * its page. Marks, limits, length and the log aren't its business. What isn't there for this member doesn't exist: null,
 * never a "you may not", which would say that it does.
 */
interface Source
{
    /** The first half of an id: "discussion" in "discussion:12". */
    public function kind(): string;

    /** @return list<Hit> best first */
    public function find(User $member, Wanted $wanted): array;

    /** @param int $after where to go on, from Page::$after */
    public function open(User $member, string $id, int $after, int $letters): ?Page;

    /**
     * Whether an address on this community is one of these.
     *
     * @param  array<string, mixed>  $parameters  of the route
     * @return string|null the id: "discussion:12"
     */
    public function at(string $route, array $parameters): ?string;

    /**
     * What these are called, for "What my assistant did". Only what this member may see now.
     *
     * @param  list<string>  $ids
     * @return array<int|string, array{title: string, url: string}> by id
     */
    public function names(User $member, array $ids): array;
}
