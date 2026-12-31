<?php

namespace Forumwright\AiConnect;

use Forumwright\AiConnect\SignIn\Apps;
use Forumwright\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One app of one member. What it may do is read from here at every call: a key only says which connection it is.
 *
 * @property int $id
 * @property int $user_id
 * @property string $app one we know (SignIn\Apps::KNOWN), or "other"
 * @property string $name what it's called on our pages
 * @property string $host where it returns to
 * @property string $may read | draft
 * @property string $seal
 * @property Carbon $made_at
 * @property Carbon|null $ready_at its app has come for the key
 * @property Carbon|null $asked_at the last call
 * @property Carbon|null $paused_at
 * @property Carbon|null $ended_at
 */
final class Connection extends Model
{
    public const READ = 'read';

    public const DRAFT = 'draft';

    /** Most apps of one member at the same time. */
    public const MOST = 20;

    public $timestamps = false;

    protected $table = 'forumwright_ai_connect_connections';

    protected $guarded = [];

    protected $attributes = ['may' => self::READ];

    protected function casts(): array
    {
        return ['user_id' => 'integer', 'made_at' => 'datetime', 'ready_at' => 'datetime', 'asked_at' => 'datetime', 'paused_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    /** @return Builder<self> the ones a member has now */
    public static function of(User $member): Builder
    {
        return self::query()->where('user_id', $member->id)->whereNotNull('ready_at')->whereNull('ended_at')->orderByDesc('id');
    }

    /** What changes when the member picks another password: every connection from before it is over. */
    public static function seal(User $member, ?string $password = null): string
    {
        return hash_hmac('sha256', $member->id.'|'.($password ?? $member->getAuthPassword()), (string) config('app.key'));
    }

    /**
     * Whether it still counts for this member: not disconnected, no new password, not signed out everywhere, not suspended
     * and not erased. What the community allows is asked apart (Door).
     */
    public function stands(User $member): bool
    {
        return $this->ended_at === null && $this->user_id === $member->id && hash_equals($this->seal, self::seal($member))
            && ! $member->isSuspended() && $member->anonymized_at === null && $member->isFromHere()
            && ($member->signed_out_at === null || $this->made_at->gt($member->signed_out_at));
    }

    /** Whether only that company can be at the address it returns to. An app on a computer may be any. */
    public function isSure(): bool
    {
        return Apps::KNOWN[$this->app][3] ?? false;
    }

    public function isOnAComputer(): bool
    {
        return $this->host === 'localhost';
    }

    /** Over, at once: its keys go, what it did stays readable for its member. */
    public function end(): void
    {
        self::query()->whereKey($this->id)->whereNull('ended_at')->update(['ended_at' => now()]);
        SignIn\Keys::forget($this->id);
        $this->ended_at ??= now();
    }
}
