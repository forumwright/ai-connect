<?php

namespace Forumwright\AiConnect\Courses;

use Forumwright\Groups\JoinGates;
use Forumwright\Models\Course;
use Forumwright\Models\Group;
use Forumwright\Models\GroupMember;
use Forumwright\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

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

        return $group === null || $group->paid_amount !== null || self::isSold($group);
    }

    /**
     * A group without a price can be one that people paid for: it had a price once, or it comes with something that's sold.
     * Paused, over, or what they bought gives something else today: they paid for it all the same, and sells() says nothing
     * then. A draft was never sold. If Pro's tables or another extension can't answer, it counts as sold: nobody gets an error.
     */
    private static function isSold(Group $group): bool
    {
        $id = (string) $group->id;
        try {
            return (Schema::hasTable('pro_group_subscriptions') && DB::table('pro_group_subscriptions')->where('group_id', $group->id)->exists())
                || (Schema::hasTable('pro_products') && (DB::table('pro_products')->where('gives', 'group')->where('gives_what', $id)->where('status', '!=', 'draft')->exists()
                    || DB::table('pro_purchases')->where(fn ($q) => $q->where('given', 'group')->where('given_what', $id))->orWhere('given_what', 'group:'.$id)->exists())) // "group:12": they had it already
                || app(JoinGates::class)->sells($group, null) !== []; // by another extension
        } catch (Throwable $e) {
            if (Cache::add('forumwright-ai-connect:sold', 1, 86400)) { // once a day: it's asked at every lesson
                report($e);
            }

            return true;
        }
    }
}
