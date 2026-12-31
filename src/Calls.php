<?php

namespace Forumwright\AiConnect;

use Forumwright\AiConnect\Tools\CantDo;
use Forumwright\AiConnect\Tools\Takes;
use Forumwright\AiConnect\Tools\Toolbox;
use Forumwright\Errors\Number;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/** The one door every call goes through: what's allowed, how many, what's asked for, and a line for the member. */
final class Calls
{
    public const STEPS = 'forumwright_ai_connect_steps';

    public const A_MINUTE = 60;

    public const A_DAY = 2000;

    public function __construct(private readonly Toolbox $tools, private readonly Allowed $allowed) {}

    /**
     * @param  array<mixed>  $input
     * @return array<string, mixed>|null as the protocol wants it; null: there's no such tool
     */
    public function make(Asking $who, string $name, array $input): ?array
    {
        $tool = $this->tools->all()[$name] ?? null;
        if ($tool === null) {
            return null;
        }
        $began = hrtime(true);
        $refused = null;
        $did = $data = [];
        try {
            if (($wait = $this->tooMany($who)) !== null) {
                [$refused, $text] = ['many', __('ai-connect::said.no.many', ['seconds' => $wait])];
            } elseif (($no = $this->allowed->whyNot($who, $tool->drafts())) !== null) {
                [$refused, $text] = $no;
            } else {
                $answer = $tool->run($who, Takes::read($tool->takes(), $input));
                [$text, $did, $data] = [$answer->text, $answer->did, $answer->data];
            }
        } catch (CantDo $e) {
            [$refused, $text] = [$e->why, $e->getMessage()];
        } catch (Throwable $e) {
            report($e);
            [$refused, $text] = ['broke', __('ai-connect::said.no.broke', ['number' => Number::of($e)])];
        }
        $this->remember($who, $name, $did, $refused, (int) ((hrtime(true) - $began) / 1_000_000), mb_strlen($text));

        return ['content' => [['type' => 'text', 'text' => $text]], 'isError' => $refused !== null]
            + ($data !== [] && $refused === null && $who->connection->app === 'chatgpt' ? ['structuredContent' => $data] : []); // the others read the text, and would pay for both
    }

    /** Seconds to wait, when this member's apps have asked too much. All of them together: twenty apps aren't twenty members. */
    private function tooMany(Asking $who): ?int
    {
        foreach (['minute' => [self::A_MINUTE, 60], 'day' => [self::A_DAY, 86400]] as $what => [$most, $seconds]) {
            $key = 'forumwright-ai-connect:'.$what.':'.$who->member->id;
            if (RateLimiter::tooManyAttempts($key, $most)) {
                return max(1, RateLimiter::availableIn($key));
            }
            RateLimiter::hit($key, $seconds);
        }

        return null;
    }

    /**
     * For "What my assistant did". What was looked for is for the member alone, so it's kept encrypted. A line that can't be
     * written is no reason to take the answer away.
     *
     * @param  array<string, mixed>  $did
     */
    private function remember(Asking $who, string $tool, array $did, ?string $refused, int $ms, int $letters): void
    {
        rescue(function () use ($who, $tool, $did, $refused, $ms, $letters): void {
            $did = array_filter($did, fn (mixed $v): bool => $v !== null && $v !== '');
            DB::table(self::STEPS)->insert([
                'connection_id' => $who->connection->id, 'user_id' => $who->member->id, 'tool' => $tool, 'what' => $did === [] ? null : Crypt::encryptString((string) json_encode($did, JSON_UNESCAPED_UNICODE)),
                'refused' => $refused, 'ms' => $ms, 'letters' => $letters, 'asked_at' => now(),
            ]);
            // Once a minute is enough for "four minutes ago".
            if ($who->connection->asked_at === null || $who->connection->asked_at->lt(now()->subMinute())) {
                Connection::query()->whereKey($who->connection->id)->update(['asked_at' => now()]);
            }
        });
    }
}
