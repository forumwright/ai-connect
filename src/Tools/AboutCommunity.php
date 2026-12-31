<?php

namespace Forumwright\AiConnect\Tools;

use Forumwright\AiConnect\Allowed;
use Forumwright\AiConnect\Asking;
use Forumwright\AiConnect\Reading\KeptOut;
use Forumwright\AiConnect\Reading\Marks;
use Forumwright\Courses\Courses;
use Forumwright\Forum\Visible;
use Forumwright\Knowledge\Articles;
use Forumwright\Models\Group;
use Forumwright\Models\KbSection;
use Forumwright\Models\Tag;
use Forumwright\Settings\Settings;
use Forumwright\Support\SiteAddress;
use Illuminate\Support\Collection;

/** Where am I, as whom, and what may I do? Also the quickest way to see whether it works. */
final class AboutCommunity implements Tool
{
    private const EACH = 25;

    public function __construct(private readonly Settings $settings, private readonly Visible $visible, private readonly Articles $articles, private readonly Courses $courses, private readonly KeptOut $kept) {}

    public function name(): string
    {
        return 'about_community';
    }

    public function title(): string
    {
        return __('ai-connect::said.tools.about_community.0');
    }

    public function about(): string
    {
        return __('ai-connect::said.tools.about_community.1');
    }

    public function takes(): array
    {
        return [];
    }

    public function drafts(): bool
    {
        return false;
    }

    public function run(Asking $who, array $input): Answer
    {
        $me = $who->member;
        $marks = new Marks;
        $seen = $this->visible->for($me);
        $tags = Tag::query()->whereIn('id', array_diff($seen['tags'], $this->kept->ids('tag')) ?: [0])->orderBy('position')->orderBy('name')->limit(self::EACH + 1)->pluck('name');
        [$mine, $open] = $seen['groups']->reject(fn (Group $g): bool => in_array($g->id, $this->kept->chosen('group'), true))->partition(fn (Group $g): bool => in_array($g->id, $seen['memberOf'], true));
        $sections = $this->articles->open($me)->reject(fn (KbSection $s): bool => in_array($s->id, $this->kept->ids('section'), true))->map(fn (KbSection $s): string => $s->name)->values();
        $courses = $this->courses->listed($me)->orderByDesc('published_at')->limit(self::EACH + 1)->pluck('title');
        $names = fn (string $what, Collection $of): ?string => $of->isEmpty() ? null : __('ai-connect::said.about.'.$what).': '.$of->take(self::EACH)->map(Marks::plain(...))->implode(', ').($of->count() > self::EACH ? ' …' : '');
        $lines = [
            __('ai-connect::said.about.site', ['site' => Marks::plain((string) $this->settings->get('site.name', config('app.name'))), 'url' => SiteAddress::root()]),
            __('ai-connect::said.rule'),
            $marks->around(__('ai-connect::said.about.you', ['name' => $me->display_name, 'handle' => $me->handle])),
            $marks->around(__('ai-connect::said.about.here'), implode("\n", array_filter([
                $names('tags', $tags), $names('mine', $mine->pluck('name')), $names('groups', $open->pluck('name')), $names('guides', $sections), $names('courses', $courses),
            ])) ?: '–'),
            __('ai-connect::said.about.'.($who->mayDraft() ? 'drafts' : 'reads'), ['page' => Allowed::page()]),
            __('ai-connect::said.about.never'),
        ];

        return new Answer(implode("\n\n", $lines));
    }
}
