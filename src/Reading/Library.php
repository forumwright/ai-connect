<?php

namespace Forumwright\AiConnect\Reading;

use Forumwright\Models\User;
use Forumwright\Support\SiteAddress;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/** Everything apps can find and read. Extensions will add theirs here. */
final class Library
{
    /** @var array<string, Source>|null */
    private ?array $sources = null;

    public function __construct(private readonly Container $app, private readonly Router $router) {}

    /** @return array<string, Source> by kind */
    public function sources(): array
    {
        return $this->sources ??= collect([Discussions::class, Guides::class, Lessons::class, Outlines::class])->map(fn (string $c): Source => $this->app->make($c))->keyBy(fn (Source $s): string => $s->kind())->all();
    }

    public function discussions(): Discussions
    {
        return $this->app->make(Discussions::class);
    }

    public function get(string $kind): ?Source
    {
        return $this->sources()[$kind] ?? null;
    }

    /**
     * What fetch was given: an id from search, or an address of this community.
     *
     * @return array{Source, string}|null
     */
    public function which(string $said): ?array
    {
        if (preg_match('/^([a-z][a-z-]{1,30}):([A-Za-z0-9_-]{1,60})$/D', $said, $m) === 1) {
            return ($source = $this->get($m[1])) === null ? null : [$source, $m[2]];
        }
        if (preg_match('~^https?://~i', $said) !== 1 || ! SiteAddress::isOwn($said)) {
            return null;
        }
        $root = rtrim((string) parse_url(SiteAddress::root(), PHP_URL_PATH), '/');
        $path = (string) parse_url($said, PHP_URL_PATH);
        $path = $root !== '' && str_starts_with($path, $root.'/') ? substr($path, strlen($root)) : $path;
        try {
            $route = $this->router->getRoutes()->match(Request::create($path === '' ? '/' : $path));
        } catch (HttpExceptionInterface) {
            return null;
        }
        foreach ($this->sources() as $source) {
            $id = $source->at((string) $route->getName(), $route->parameters());
            if ($id !== null) {
                return [$source, substr($id, strlen($source->kind()) + 1)];
            }
        }

        return null;
    }

    /**
     * What these ids are called, for one member, as far as they may see them now.
     *
     * @param  list<string>  $ids  "discussion:12"
     * @return array<string, array{title: string, url: string}>
     */
    public function names(User $member, array $ids): array
    {
        $by = [];
        foreach (array_unique($ids) as $id) {
            [$kind, $number] = explode(':', $id, 2) + ['', ''];
            $by[$kind][] = $number;
        }
        $out = [];
        foreach ($by as $kind => $numbers) {
            foreach ($this->get($kind)?->names($member, $numbers) ?? [] as $number => $name) {
                $out[$kind.':'.$number] = $name;
            }
        }

        return $out;
    }
}
