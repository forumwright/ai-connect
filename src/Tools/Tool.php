<?php

namespace Forumwright\AiConnect\Tools;

use Forumwright\AiConnect\Asking;

/**
 * Something an app can do, shaped like what a person wants, not like our tables. It either reads or drafts; there is no
 * third kind. Whether this app may do it now, limits, the marks around members' words and the log are not its business: Calls.
 */
interface Tool
{
    /** Small letters and _, up to 64. It never changes: apps remember it. */
    public function name(): string;

    /** For lists people read. */
    public function title(): string;

    /** For the app: when to use it, and what comes back. The important words first. */
    public function about(): string;

    /** @return array<string, Takes> name => what it is */
    public function takes(): array;

    /** Whether it writes a draft. One that only reads says no. */
    public function drafts(): bool;

    /**
     * @param  array<string, mixed>  $input  checked against takes(): what's missing is null
     *
     * @throws CantDo with a sentence that says what to do instead
     */
    public function run(Asking $who, array $input): Answer;
}
