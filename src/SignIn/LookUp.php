<?php

namespace Forumwright\AiConnect\SignIn;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

/** Reads the document of one app, while its member's page waits. Once: whoever wants it again asks again. */
final class LookUp implements ShouldQueue
{
    use Dispatchable, Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(public readonly string $hash) {}

    public function handle(Documents $documents): void
    {
        $documents->look($this->hash);
    }
}
