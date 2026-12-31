<?php

namespace Forumwright\AiConnect\Reading;

use Forumwright\AiConnect\Courses\Choice;
use Forumwright\AiConnect\Tools\CantDo;
use Forumwright\Courses\Courses;
use Forumwright\Models\Course;
use Forumwright\Models\CourseLesson;
use Forumwright\Models\User;

/**
 * One lesson, for whoever may open it now. Its instructor decides whether apps may read it:
 * Courses\Choice. Whoever runs a course reads their own.
 */
final class Lessons implements Source
{
    public const KIND = 'lesson';

    public function __construct(private readonly Courses $courses, private readonly Choice $choice) {}

    public function kind(): string
    {
        return self::KIND;
    }

    /** They're found through the course (Outlines), not by words. */
    public function find(User $member, Wanted $wanted): array
    {
        return [];
    }

    public function open(User $member, string $id, int $after, int $letters): ?Page
    {
        [$lesson, $course] = $this->both((int) $id);
        if ($lesson === null || $course === null || ! $this->courses->opens($member, $course, $lesson)) {
            return null;
        }
        if (! $this->goOut($member, $course)) {
            throw new CantDo('paid', ['page' => (new Marks)->around($lesson->url($course))]); // the course's name is in it
        }
        [$part, $next] = Guides::cut(Marks::without(Plain::of($lesson->body)), $after, $letters);
        $facts = array_values(array_filter([
            $lesson->isPublished() ? null : __('ai-connect::said.draft'),
            $lesson->minutes > 0 ? trans_choice('ai-connect::said.minutes', $lesson->minutes, ['n' => $lesson->minutes]) : null,
            $lesson->video_kind === 'none' ? null : __('ai-connect::said.video'),
        ]));

        return new Page(self::KIND.':'.$lesson->id, $lesson->url($course), $lesson->title, $course->title, $facts, [[__('ai-connect::said.instructor'), $part]], $next);
    }

    public function at(string $route, array $parameters): ?string
    {
        return $route === 'forumwright.courses.lesson' ? self::KIND.':'.(int) strtok((string) ($parameters['lesson'] ?? ''), '-') : null;
    }

    public function names(User $member, array $ids): array
    {
        $out = [];
        foreach ($ids as $id) {
            [$lesson, $course] = $this->both((int) $id);
            if ($lesson !== null && $course !== null && $this->courses->opens($member, $course, $lesson)) {
                $out[(string) $id] = ['title' => $lesson->title, 'url' => $lesson->url($course)];
            }
        }

        return $out;
    }

    /** Whether an app may read this course's lessons: as its instructor says (Choice). Whoever runs it reads it anyway. */
    public function goOut(User $member, Course $course): bool
    {
        return $this->courses->canEdit($member, $course) || $this->choice->reads($course);
    }

    /** @return array{CourseLesson|null, Course|null} */
    private function both(int $id): array
    {
        $lesson = CourseLesson::query()->find($id);

        return [$lesson, $lesson === null ? null : Course::query()->with('group')->find($lesson->course_id)];
    }
}
