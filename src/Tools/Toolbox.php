<?php

namespace Forumwright\AiConnect\Tools;

use Illuminate\Contracts\Container\Container;

/**
 * Every tool there is, in an order that never changes. The same for everybody: apps keep the list for hours, so one that
 * came and went with a right would be missing when it's needed. A tool that isn't allowed says so when it's called.
 */
final class Toolbox
{
    private const OURS = [AboutCommunity::class, Search::class, Fetch::class, MyCourses::class, CatchUp::class];

    /** @var array<string, Tool>|null */
    private ?array $tools = null;

    public function __construct(private readonly Container $app) {}

    /** @return array<string, Tool> by name */
    public function all(): array
    {
        return $this->tools ??= collect(self::OURS)->map(fn (string $c): Tool => $this->app->make($c))->keyBy(fn (Tool $t): string => $t->name())->all();
    }

    /** @return list<array<string, mixed>> as apps get it */
    public function list(): array
    {
        return array_values(array_map(function (Tool $tool): array {
            $takes = $tool->takes();

            return [
                'name' => $tool->name(), 'title' => $tool->title(), 'description' => $tool->about(),
                'inputSchema' => ['type' => 'object', 'properties' => $takes === [] ? (object) [] : array_map(fn (Takes $t): array => $t->schema(), $takes),
                    'required' => array_keys(array_filter($takes, fn (Takes $t): bool => $t->needed)), 'additionalProperties' => false],
                // Left out, each of these counts as the worst case. A draft is seen by its member alone, and can be taken back.
                'annotations' => ['title' => $tool->title(), 'readOnlyHint' => ! $tool->drafts(), 'destructiveHint' => false, 'idempotentHint' => ! $tool->drafts(), 'openWorldHint' => false],
            ];
        }, $this->all()));
    }
}
