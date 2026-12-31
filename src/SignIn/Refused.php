<?php

namespace Forumwright\AiConnect\SignIn;

use RuntimeException;

/** Something in the sign-in isn't right. The first word is the standard's, the sentence is for whoever builds the app. */
final class Refused extends RuntimeException
{
    public function __construct(public readonly string $error, string $why, public readonly int $status = 400)
    {
        parent::__construct($why);
    }
}
