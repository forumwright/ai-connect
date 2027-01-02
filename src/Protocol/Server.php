<?php

namespace Forumwright\AiConnect\Protocol;

use Forumwright\AiConnect\Asking;
use Forumwright\AiConnect\Reading\Marks;
use Forumwright\Settings\Settings;
use Forumwright\Settings\Theme;
use Laravel\Mcp\Enums\CacheScope;
use Laravel\Mcp\Schema\Icon;
use Laravel\Mcp\Server as Base;
use Laravel\Mcp\Server\Attributes\Cacheable;
use Laravel\Mcp\Server\Contracts\Transport;
use Laravel\Mcp\Server\Methods\Discover;
use Laravel\Mcp\Server\Methods\Initialize;
use Laravel\Mcp\Server\Methods\Listen;
use Laravel\Mcp\Server\Methods\Ping;

/**
 * laravel/mcp speaks the protocol: both generations of it, on one address, without a session. What's asked and answered is
 * ours (ListTools, CallTool). Its service provider isn't used: that would hang something on every page of the site.
 */
final class Server extends Base
{
    protected string $name = 'forumwright';

    protected string $version = '0.1.2';

    /** Tools, and nothing we don't have. */
    protected array $capabilities = [self::CAPABILITY_TOOLS => ['listChanged' => false]];

    protected array $methods = [
        'tools/list' => ListTools::class,
        'tools/call' => CallTool::class,
        'server/discover' => Discover::class,
        'initialize' => Initialize::class,
        'ping' => Ping::class,
        'subscriptions/listen' => Listen::class,
    ];

    public function __construct(Transport $transport, Settings $settings, public readonly Asking $who)
    {
        parent::__construct($transport);
        // Our words, and the community's name as its owner set it. Never anything a member wrote.
        $this->instructions = __('ai-connect::said.instructions', ['site' => Marks::plain((string) $settings->get('site.name', config('app.name')))]);
    }

    /** The community's own icon, as its owner set it. Not every app shows it. */
    protected function icons(): array
    {
        $icon = fn (int $size): Icon => Icon::from(app(Theme::class)->icon($size), 'image/png', ["{$size}x{$size}"]);

        return [$icon(192), $icon(512)];
    }

    /** The list is the same for everybody and changes with a new version only. */
    protected function cacheHints(): array
    {
        return ['tools/list' => new Cacheable(3_600_000, CacheScope::Private), 'server/discover' => new Cacheable(3_600_000, CacheScope::Private)];
    }
}
