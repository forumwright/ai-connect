<?php

namespace Forumwright\AiConnect\Admin;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Forumwright\Access\AccessResolver;
use Forumwright\Access\AuditLog;
use Forumwright\Access\Effect;
use Forumwright\Access\RoleEditor;
use Forumwright\Admin\Hero;
use Forumwright\Admin\Pages\Roles;
use Forumwright\AiConnect\Allowed;
use Forumwright\AiConnect\Quiet;
use Forumwright\AiConnect\Reading\KeptOut;
use Forumwright\AiConnect\SignIn\Ways;
use Forumwright\Groups\GroupAccess;
use Forumwright\Models\Group;
use Forumwright\Models\KbSection;
use Forumwright\Models\Role;
use Forumwright\Models\Tag;
use Forumwright\Models\User;
use Forumwright\View\Icons;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Number;
use Illuminate\Validation\ValidationException;

/** Extensions › AI Connect: who may, how much it's used, and whether the hosting goes along. */
final class Overview extends Page
{
    protected string $view = 'ai-connect::admin.overview';

    protected static ?string $slug = 'ai-connect';

    protected static ?int $navigationSort = 75;

    public bool $everybody = false;

    /** A name, to keep a place out. */
    public string $find = '';

    public function mount(): void
    {
        $this->everybody = self::roles()->contains('key', 'member');
    }

    public function getTitle(): string
    {
        return __('ai-connect::owner.title');
    }

    /** The band is the first thing one sees, so the title above it is for screen readers alone. */
    public function getHeader(): View
    {
        return view('ai-connect::admin.title', ['title' => $this->getTitle()]);
    }

    public static function getNavigationLabel(): string
    {
        return __('ai-connect::owner.title');
    }

    public static function getNavigationIcon(): Htmlable
    {
        return Icons::svg('ai-connect:plug', 24);
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.manage') ?? false;
    }

    /** "Members may connect an AI app": core's own way to change a role, with its checks and its entry under "Who did what". */
    public function updatedEverybody(): void
    {
        $me = $this->may();
        $on = $this->everybody;
        try {
            DB::transaction(function () use ($me, $on): void {
                // Off is off for everybody. Whoever wants it for some roles only sets that in Roles.
                foreach ($on ? Role::query()->where('key', 'member')->get() : self::roles() as $role) {
                    app(RoleEditor::class)->setEffect($me, $role, Allowed::CONNECT, $on ? Effect::Allow : null);
                }
            });
        } catch (ValidationException $e) {
            $this->everybody = ! $on;
            Notification::make()->title($e->getMessage())->danger()->send();

            return;
        }
        Notification::make()->title(__('ai-connect::owner.who.'.($on ? 'now_on' : 'now_off')))->success()->send();
    }

    public function keep(string $kind, int $id, bool $out): void
    {
        $me = $this->may();
        $name = in_array($kind, KeptOut::KINDS, true) ? $this->places($kind)->whereKey($id)->value('name') : null;
        // Nothing of ours, or a place this admin can't see. Letting apps back in needs no name, only that it's on the list.
        if ($name === null && ($out || ! in_array($kind, KeptOut::KINDS, true) || ! in_array($id, app(KeptOut::class)->chosen($kind), true))) {
            return;
        }
        app(KeptOut::class)->set($kind, $id, $out);
        app(AuditLog::class)->record($me, $out ? 'ai_connect.kept_out' : 'ai_connect.let_in', details: ['kind' => $kind, 'name' => (string) $name]);
        $this->find = '';
    }

    /** @return Builder<Tag>|Builder<Group>|Builder<KbSection> a course's own group isn't one: the course has its own switch. A group that's closed to this admin isn't there for them, here either */
    private function places(string $kind): Builder
    {
        return match ($kind) {
            'tag' => Tag::query(),
            'group' => app(GroupAccess::class)->readable($this->may(), Group::query()->whereNull('course_id')),
            default => KbSection::query(),
        };
    }

    /** @return list<array{kind: string, id: int, name: string|null}> */
    private function keptOut(): array
    {
        $out = [];
        foreach (KeptOut::KINDS as $kind) {
            $ids = app(KeptOut::class)->chosen($kind);
            $names = $ids === [] ? [] : $this->places($kind)->whereIn('id', $ids)->pluck('name', 'id')->all();
            foreach ($ids as $id) {
                $out[] = ['kind' => $kind, 'id' => $id, 'name' => $names[$id] ?? ($kind === 'group' && Group::query()->whereKey($id)->exists() ? __('ai-connect::owner.knows.closed') : null)];
            }
        }

        return $out;
    }

    /** @return list<array{kind: string, id: int, name: string|null}> */
    private function found(): array
    {
        $name = trim($this->find);
        $out = [];
        foreach (mb_strlen($name) < 2 ? [] : KeptOut::KINDS as $kind) {
            foreach ($this->places($kind)->whereNotIn('id', app(KeptOut::class)->ids($kind) ?: [0])->whereLike('name', '%'.addcslashes($name, '%_\\').'%')->orderBy('name')->limit(6)->pluck('name', 'id') as $id => $is) {
                $out[] = ['kind' => $kind, 'id' => (int) $id, 'name' => (string) $is];
            }
        }

        return $out;
    }

    /** @return Collection<int, Role> those that have it. Owners may do everything, so they aren't in it */
    private static function roles(): Collection
    {
        return Role::query()->whereIn('id', DB::table('role_permissions')->select('role_id')->where('permission', Allowed::CONNECT)->where('scope', '')->where('effect', Effect::Allow->value))->orderByDesc('position')->get()->toBase();
    }

    private function may(): User
    {
        $me = auth()->user();
        abort_unless($me instanceof User && self::canAccess(), 403);

        return $me;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $me = $this->may();
        $n = app(Numbers::class)->look();
        $roles = self::roles();
        $on = $roles->isNotEmpty();
        $say = fn (int|float $v): string => (string) Number::format($v, maxPrecision: 1, locale: app()->getLocale());

        return [
            'n' => $n, 'on' => $on, 'quiet' => count(Quiet::connections()), 'kept' => $this->keptOut(), 'found' => $this->found(), 'some' => $on && ! $this->everybody ? $roles->map(fn (Role $r): string => $r->name)->all() : [], 'say' => $say,
            'mayRoles' => app(AccessResolver::class)->can($me, 'roles.manage'), 'toRoles' => Roles::canAccess() ? Roles::getUrl() : null, 'server' => Ways::server(),
            'hero' => new Hero(area: $on ? 'good' : 'needs', icon: Icons::svg('ai-connect:plug', 28), title: __('ai-connect::owner.title'), line: __('ai-connect::owner.hero.'.($on ? 'on' : 'off')),
                rings: [['v' => $say($n['members']), 't' => trans_choice('ai-connect::owner.hero.members', $n['members'])], ['v' => $say($n['asked']), 't' => trans_choice('ai-connect::owner.hero.asked', $n['asked'])],
                    ['v' => $n['ms'] === null ? '–' : __('ai-connect::owner.hero.seconds', ['n' => $say(max(0.1, $n['ms'] / 1000))]), 't' => __('ai-connect::owner.hero.fast'), 'c' => 'ok']]),
        ];
    }
}
