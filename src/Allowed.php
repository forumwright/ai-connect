<?php

namespace Forumwright\AiConnect;

use Forumwright\Access\AccessResolver;
use Forumwright\Door\Door;
use Forumwright\Models\User;
use Forumwright\Support\SiteAddress;

/** What the community and the member allow, asked at every call. A no is a sentence that says what to do. */
final class Allowed
{
    /** The right in Roles and permissions. */
    public const CONNECT = 'ai_connect.connect';

    public function __construct(private readonly AccessResolver $access, private readonly Door $door) {}

    public function mayConnect(?User $member): bool
    {
        return $member !== null && $this->door->lets($member) && $member->hasArrived() && $this->access->can($member, self::CONNECT);
    }

    /** @return array{0: string, 1: string}|null why not, and the sentence for the app. Null: go on */
    public function whyNot(Asking $who, bool $drafts = false): ?array
    {
        $why = match (true) {
            $who->connection->paused_at !== null => 'paused',
            ! $this->mayConnect($who->member) => 'right',
            $drafts && ! $who->mayDraft() => 'reads',
            default => null,
        };

        return $why === null ? null : [$why, __('ai-connect::said.no.'.$why, ['name' => Reading\Marks::plain($who->member->display_name), 'page' => self::page()])];
    }

    public static function page(): string
    {
        return SiteAddress::during(fn (): string => route('ai-connect.own'));
    }
}
