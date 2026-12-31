<?php

namespace Forumwright\AiConnect\Reading;

use Forumwright\Courses\Courses;
use Forumwright\Models\Course;
use Forumwright\Models\CourseLesson;
use Forumwright\Models\User;

/** A course as its page shows it: what it's about, its lessons, what this member has done and what isn't open yet. */
final class Outlines implements Source
{
    public const KIND = 'course';

    public function __construct(private readonly Courses $courses, private readonly Lessons $lessons) {}

    public function kind(): string
    {
        return self::KIND;
    }

    /** They're found through my_courses and about_community. */
    public function find(User $member, Wanted $wanted): array
    {
        return [];
    }

    public function open(User $member, string $id, int $after, int $letters): ?Page
    {
        $course = Course::query()->with('group')->find((int) $id);
        $enrollment = $course === null ? null : $this->courses->enrollment($member, $course);
        if ($course === null || ! $this->courses->canSee($member, $course, $enrollment)) {
            return null;
        }
        $editor = $this->courses->canEdit($member, $course);
        $access = $this->courses->hasAccess($member, $course, $enrollment);
        $outline = $this->courses->outline($member, $course, $enrollment, $editor);
        $goesOut = $this->lessons->goOut($member, $course);
        $lines = [];
        foreach ($outline['modules'] as $module) {
            $state = $outline['state'][$module->id];
            $lines[] = "\n".$module->title.match (true) {
                $state['open'] => '',
                $state['opens_at'] !== null => ' ('.__('ai-connect::said.course.opens', ['day' => $state['opens_at']->format('Y-m-d')]).')',
                $state['after'] !== null => ' ('.__('ai-connect::said.course.opens_after', ['module' => $state['after']]).')',
                default => ' ('.__('ai-connect::said.course.later').')',
            };
            if (! $state['open']) { // as on its page: how many, and not what they're called
                $lines[] = '- '.trans_choice('ai-connect::said.course.n', $module->lessons->count(), ['n' => $module->lessons->count()]);

                continue;
            }
            foreach ($module->lessons as $lesson) {
                /** @var CourseLesson $lesson */
                $open = $goesOut && $this->courses->canOpen($member, $course, $lesson, $outline, $access);
                $lines[] = '- '.implode(' · ', array_filter([$open ? Lessons::KIND.':'.$lesson->id : null, $lesson->title,
                    $lesson->minutes > 0 ? trans_choice('ai-connect::said.minutes', $lesson->minutes, ['n' => $lesson->minutes]) : null,
                    isset($outline['done'][$lesson->id]) ? __('ai-connect::said.course.done') : null,
                    $lesson->isPublished() ? null : __('ai-connect::said.draft')]));
            }
        }
        $about = array_filter([(string) $course->pitch, Marks::without(Plain::of((string) $course->description)), implode("\n", array_map(fn (string $o): string => '- '.$o, $course->outcomes ?? []))]);
        [$part, $next] = Guides::cut(trim(implode("\n", $lines))."\n\n".implode("\n\n", $about), $after, $letters);
        $facts = array_values(array_filter([
            $course->isPublished() ? null : __($course->isClosed() ? 'ai-connect::said.course.closed' : 'ai-connect::said.draft'),
            match (true) {
                $access && $enrollment !== null => __('ai-connect::said.course.far', ['done' => $outline['completed'], 'of' => $outline['required']]),
                $editor => __('ai-connect::said.course.runs'),
                default => __('ai-connect::said.course.not_in'),
            },
            $access && $goesOut && $outline['next'] !== null ? __('ai-connect::said.course.next', ['id' => Lessons::KIND.':'.$outline['next']->id]) : null,
            $goesOut ? null : __('ai-connect::said.course.paid'),
        ]));

        return new Page(self::KIND.':'.$course->id, $course->url(), $course->title, __('ai-connect::said.course.one'), $facts, [[__('ai-connect::said.course.lessons'), $part]], $next);
    }

    public function at(string $route, array $parameters): ?string
    {
        // Whether it's there for this member is decided in open().
        $id = $route === 'forumwright.courses.show' ? Course::query()->where('slug', (string) ($parameters['course'] ?? ''))->value('id') : null;

        return $id === null ? null : self::KIND.':'.$id;
    }

    public function names(User $member, array $ids): array
    {
        $out = [];
        foreach (Course::query()->with('group')->whereIn('id', array_map(intval(...), $ids))->get() as $course) {
            if ($this->courses->canSee($member, $course)) {
                $out[(string) $course->id] = ['title' => $course->title, 'url' => $course->url()];
            }
        }

        return $out;
    }
}
