<?php

namespace Forumwright\AiConnect\Tools;

use Carbon\CarbonImmutable;
use Throwable;

/** One thing a tool wants to know. It writes its part of the list apps get, and checks what they send. */
final readonly class Takes
{
    /** @param list<string> $of */
    private function __construct(public string $kind, public string $about, public bool $needed = false, public int $most = 0, public array $of = []) {}

    public static function text(string $about, int $most, bool $needed = false): self
    {
        return new self('text', $about, $needed, $most);
    }

    public static function number(string $about, bool $needed = false): self
    {
        return new self('number', $about, $needed);
    }

    /** A day, 2026-12-31. */
    public static function day(string $about): self
    {
        return new self('day', $about);
    }

    /** @param list<string> $of */
    public static function oneOf(array $of, string $about): self
    {
        return new self('one', $about, of: $of);
    }

    /** @return array<string, mixed> */
    public function schema(): array
    {
        return ['type' => $this->kind === 'number' ? 'integer' : 'string'] + ($this->of === [] ? [] : ['enum' => $this->of]) + ['description' => $this->about]
            + ($this->most > 0 ? ['maxLength' => $this->most] : []) + ($this->kind === 'number' ? ['minimum' => 0] : []) + ($this->kind === 'day' ? ['format' => 'date'] : []);
    }

    /**
     * @param  array<string, self>  $takes
     * @param  array<mixed>  $input
     * @return array<string, mixed>
     */
    public static function read(array $takes, array $input): array
    {
        $unknown = array_diff(array_keys($input), array_keys($takes));
        if ($unknown !== []) {
            throw new CantDo('unknown', ['field' => mb_substr(mb_scrub((string) reset($unknown)), 0, 40), 'fields' => implode(', ', array_keys($takes)) ?: '–']);
        }
        $out = [];
        foreach ($takes as $name => $one) {
            $out[$name] = $one->one($name, $input[$name] ?? null);
        }

        return $out;
    }

    private function one(string $name, mixed $said): mixed
    {
        if ($said === null || $said === '' || (is_string($said) && trim($said) === '')) {
            return $this->needed ? throw new CantDo('needed', ['field' => $name]) : null;
        }
        if ($this->kind === 'number') {
            // Some apps send numbers as words.
            return (is_int($said) || (is_string($said) && ctype_digit($said) && strlen($said) < 16)) && (int) $said >= 0 ? (int) $said : throw new CantDo('number', ['field' => $name]);
        }
        if (! is_string($said) && ! is_int($said)) {
            throw new CantDo('text', ['field' => $name]);
        }
        $said = trim(mb_scrub((string) $said));
        if ($this->kind === 'one') {
            return in_array(mb_strtolower($said), $this->of, true) ? mb_strtolower($said) : throw new CantDo('one', ['field' => $name, 'of' => implode(', ', $this->of)]);
        }
        if ($this->kind === 'day') {
            try {
                return preg_match('/^\d{4}-\d{2}-\d{2}/', $said) === 1 ? CarbonImmutable::createFromFormat('!Y-m-d', substr($said, 0, 10)) : throw new CantDo('day', ['field' => $name]);
            } catch (CantDo $e) {
                throw $e;
            } catch (Throwable) {
                throw new CantDo('day', ['field' => $name]);
            }
        }
        if (mb_strlen($said) > $this->most) {
            throw new CantDo('long', ['field' => $name, 'most' => $this->most]);
        }

        return $said;
    }
}
