<?php

namespace Forumwright\AiConnect;

use Forumwright\Models\User;

/** Who's asking: an app, as its member. Both are read anew for every call. */
final readonly class Asking
{
    public function __construct(public User $member, public Connection $connection) {}

    public function mayDraft(): bool
    {
        return $this->connection->may === Connection::DRAFT;
    }
}
