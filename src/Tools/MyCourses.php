<?php

namespace Forumwright\AiConnect\Tools;

use Forumwright\AiConnect\Asking;
use Forumwright\AiConnect\Reading\Lessons;
use Forumwright\AiConnect\Reading\Marks;
use Forumwright\AiConnect\Reading\Outlines;
use Forumwright\Courses\Courses;
use Forumwright\Members\Zones;
use Forumwright\Models\Course;
use Forumwright\Models\CourseEnrollment;
use Forumwright\Models\CourseLesson;
use Forumwright\Models\GroupMember;
use Forumwright\Models\User;
use Illuminate\Support\Collection;

/** "Where was I?": the courses a member takes, how far they are, and those they run. One of them completely comes from fetch. */
final class MyCourses implements Tool
{
    private const EACH = 12;

    /** So far it looks, to say how many more there are. */
    private const MOST = 100;

    public function __construct(private readonly Courses $courses, private readonly Lessons $lessons, private readonly Zones $zones) {}

    public function name(): string
    {
        return 'my_courses';
    }

    public function title(): string
    {
        return __('ai-connect::said.tools.my_courses.0');
    }

    public function about(): string
    {
        return __('ai-connect::said.tools.my_courses.1');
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
        $groups = GroupMember::query()->where('user_id', $me->id)->where('state', 'active')->get(['group_id', 'role']);
        $runs = Course::query()->whereIn('group_id', $groups->whereIn('role', ['owner', 'moderator'])->pluck('group_id')->all() ?: [0])->orderByDesc('id')->limit(self::MOST)->get(['id', 'title', 'slug', 'status', 'published_at', 'lessons_count', 'students_count']);
        $takes = $this->taken($me, $groups, $runs);
        $lines = [__('ai-connect::said.rule')];
        if ($takes->isNotEmpty()) {
            $lines[] = __('ai-connect::said.course.takes')."\n".$takes->take(self::EACH)->map(fn (CourseEnrollment $e, int $i): string => $this->line($me, $e, $i === 0, $marks))->implode("\n\n").$this->more($takes);
        }
        if ($runs->isNotEmpty()) {
            $lines[] = __('ai-connect::said.course.runs_these')."\n".$runs->take(self::EACH)->map(fn (Course $c): string => '- '.implode(' · ', array_filter([Outlines::KIND.':'.$c->id,
                $c->isPublished() ? null : __($c->isClosed() ? 'ai-connect::said.course.closed' : 'ai-connect::said.draft'), trans_choice('ai-connect::said.course.n', $c->lessons_count, ['n' => $c->lessons_count]),
                trans_choice('ai-connect::said.course.students', $c->students_count, ['n' => $c->students_count])]))."\n".$marks->around($c->title.' · '.$c->url()))->implode("\n\n").$this->more($runs);
        }
        if ($takes->isEmpty()) {
            $others = $this->courses->listed($me)->whereNotIn('id', $runs->pluck('id')->all())->orderByDesc('published_at')->limit(5)->get();
            $lines[] = __('ai-connect::said.course.'.($others->isEmpty() ? 'none' : 'none_yet')).($others->isEmpty() ? '' : "\n".$others->map(fn (Course $c): string => '- '.Outlines::KIND.':'.$c->id."\n".$marks->around($c->title.' · '.$c->url()))->implode("\n"));
        }

        return new Answer(implode("\n\n", $lines), ['n' => $takes->count() + $runs->count()]);
    }

    /**
     * What they take and still may open, the last one first: the rule of Courses::hasAccess(), for many at once.
     *
     * @param  Collection<int, GroupMember>  $groups
     * @param  Collection<int, Course>  $runs
     * @return Collection<int, CourseEnrollment>
     */
    private function taken(User $me, Collection $groups, Collection $runs): Collection
    {
        $in = $groups->pluck('group_id')->all();

        return CourseEnrollment::query()->where('user_id', $me->id)->whereNull('ended_at')->whereNotIn('course_id', $runs->pluck('id')->all())->whereHas('course', fn ($q) => $q->whereNotNull('published_at'))
            ->with(['course' => fn ($q) => $q->select(['id', 'slug', 'title', 'status', 'access', 'access_group_id', 'group_id', 'published_at'])])->orderByRaw('coalesce(last_seen_at, enrolled_at) desc')->orderByDesc('id')->limit(self::MOST)->get()
            ->filter(fn (CourseEnrollment $e): bool => $e->course !== null && ($e->source !== 'group' || in_array($e->course->access_group_id, $in, true)))->values()->toBase();
    }

    /** @param Collection<int, covariant object> $of */
    private function more(Collection $of): string
    {
        $n = $of->count() - self::EACH;

        return $n < 1 ? '' : "\n\n".($of->count() === self::MOST ? __('ai-connect::said.least', ['n' => $n]) : trans_choice('ai-connect::said.cut', $n, ['n' => $n])).' '.__('ai-connect::said.course.page', ['page' => route('forumwright.courses')]);
    }

    /** The first is the one they were in last: with where they stopped and what comes next. */
    private function line(User $me, CourseEnrollment $e, bool $last, Marks $marks): string
    {
        $c = $e->course;
        $facts = [Outlines::KIND.':'.$c->id, $e->completed_at === null ? null : __('ai-connect::said.course.finished', ['day' => $this->zones->local($e->completed_at, $me)->format('Y-m-d')])];
        $more = [];
        if ($last && $e->completed_at === null) {
            $outline = $this->courses->outline($me, $c, $e);
            $facts[] = __('ai-connect::said.course.far', ['done' => $outline['completed'], 'of' => $outline['required']]);
            $goesOut = $this->lessons->goOut($me, $c);
            $was = $outline['modules']->flatMap(fn ($m) => $m->lessons)->firstWhere('id', $e->last_lesson_id);
            foreach (['was' => $was, 'next' => $outline['next']] as $what => $lesson) {
                if ($lesson instanceof CourseLesson && $this->courses->canOpen($me, $c, $lesson, $outline, true)) {
                    $id = $goesOut ? Lessons::KIND.':'.$lesson->id.' ' : '';
                    $more[] = __('ai-connect::said.course.'.$what.'_line').' '.$id.$marks->around('“'.$lesson->title.'”'.(isset($outline['done'][$lesson->id]) ? ', '.__('ai-connect::said.course.done') : ''));
                }
            }
            $soon = $outline['next'] === null ? collect($outline['state'])->filter(fn (array $s): bool => ! $s['open'] && $s['opens_at'] !== null)->min(fn (array $s) => $s['opens_at']) : null;
            if ($soon !== null) {
                $more[] = __('ai-connect::said.course.goes_on', ['day' => $soon->format('Y-m-d')]);
            }
        }

        return implode("\n", ['- '.implode(' · ', array_filter($facts)), $marks->around($c->title.' · '.$c->url()), ...$more]);
    }
}
