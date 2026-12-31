<?php

namespace Forumwright\AiConnect;

use Forumwright\AiConnect\Pages\NotMeController;
use Forumwright\Models\User;
use Forumwright\Notifications\Line;
use Forumwright\Notifications\Lines;
use Forumwright\Notifications\Told;
use Forumwright\Settings\Settings;
use Illuminate\Support\Collection;

/** "Claude can now read Lens & Light as you": so somebody notices when it wasn't them. */
final class Words implements Lines
{
    public function __construct(private readonly Settings $settings) {}

    public function lines(Collection $told, User $reader): array
    {
        $connections = Connection::query()->where('user_id', $reader->id)->whereIn('id', $told->map(fn (Told $t): int => (int) $t->about)->all())->get()->keyBy('id');
        $out = [];
        foreach ($told as $t) {
            $c = $connections->get((int) $t->about);
            if ($c !== null) {
                $site = (string) $this->settings->get('site.name', config('app.name'));
                $out[$t->id] = new Line(__('ai-connect::page.told.'.($c->isSure() ? 'text' : ($c->isOnAComputer() ? 'here' : 'unknown')), ['app' => $c->name, 'place' => $c->host, 'site' => $site]), NotMeController::url($c), subject: __('ai-connect::page.told.subject'), bold: $c->name,
                    more: [__('ai-connect::page.told.more')], button: __('ai-connect::page.told.button'));
            }
        }

        return $out;
    }
}
