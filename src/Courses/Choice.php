<?php

namespace Forumwright\AiConnect\Courses;

use Forumwright\Models\Course;
use Forumwright\Models\GroupMember;
use Forumwright\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Whether students' AI apps may read a course's lessons. Whoever owns the course says so. Until they do: a course that costs
 * something, no (an app reads all of it in minutes). A free one, yes, unless somebody who runs it keeps their posts out of AI.
 */
final class Choice
{
    public const TABLE = 'forumwright_ai_connect_courses';

    public function reads(Course $course): bool
    {
        $costs = self::costs($course);
        $said = DB::table(self::TABLE)->where('course_id', $course->id)->first();
        if ($said !== null && (! $costs || $said->cost)) {
            return (bool) $said->reads;
        }

        // Nobody said anything, or it was free when they said yes: that yes doesn't count for a course people pay for.
        return ! $costs && User::query()->where('ai_posts', false)->whereIn('id', GroupMember::query()->select('user_id')->where('group_id', $course->group_id)
            ->where('state', 'active')->whereIn('role', [GroupMember::OWNER, GroupMember::MODERATOR]))->doesntExist();
    }

    public function say(Course $course, bool $reads): void
    {
        DB::table(self::TABLE)->updateOrInsert(['course_id' => $course->id], ['reads' => $reads, 'cost' => self::costs($course), 'said_at' => now()]);
    }

    /** By itself, or by way of a group one pays for. A group that's gone may have been one: nobody can tell anymore, so it counts as one. */
    public static function costs(Course $course): bool
    {
        if ($course->access !== Course::GROUP) {
            return $course->access !== Course::OPEN;
        }
        $group = $course->accessGroup()->first();

        return $group === null || $group->paid_amount !== null;
    }
}
