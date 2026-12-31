<?php

namespace Forumwright\AiConnect\Tools;

use RuntimeException;

/** It doesn't work this way. The sentence says what to do instead (said.cant.*): a test reads them all. */
final class CantDo extends RuntimeException
{
    /** @param array<string, string|int> $with */
    public function __construct(public readonly string $why, array $with = [])
    {
        parent::__construct(__('ai-connect::said.cant.'.$why, $with));
    }
}
