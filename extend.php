<?php

use Forumwright\AiConnect\Account;
use Forumwright\AiConnect\Admin\Overview;
use Forumwright\AiConnect\Allowed;
use Forumwright\AiConnect\Courses\CourseSwitch;
use Forumwright\AiConnect\Fresh;
use Forumwright\AiConnect\MembersData;
use Forumwright\AiConnect\Tidy;
use Forumwright\AiConnect\Words;
use Forumwright\Extend\Admin;
use Forumwright\Extend\Livewire;
use Forumwright\Extend\Locales;
use Forumwright\Extend\Notification;
use Forumwright\Extend\Permission;
use Forumwright\Extend\PersonalData;
use Forumwright\Extend\Routes;
use Forumwright\Extend\Schedule;
use Forumwright\Extend\View;
use Illuminate\Console\Scheduling\Schedule as Scheduler;

$words = require __DIR__.'/resources/lang/en/admin.php'; // core shows this one as it is, without translating it

return [
    (new Routes('web'))->file(__DIR__.'/routes.php')->openWhenClosed('ai-connect.file', $words['open']['files'], beforeOpening: true),

    // Apps bring a key and no session, so the door of a closed community can't know them: it's asked here at every call (Allowed).
    (new Routes(''))->file(__DIR__.'/apps.php')
        ->openWhenClosed('ai-connect.server', $words['open']['server'], beforeOpening: true)
        ->openWhenClosed('ai-connect.server.other', $words['open']['server'], beforeOpening: true)
        ->openWhenClosed('ai-connect.place', $words['open']['ways'], beforeOpening: true)
        ->openWhenClosed('ai-connect.place.own', $words['open']['ways'], beforeOpening: true)
        ->openWhenClosed('ai-connect.sign-in', $words['open']['ways'], beforeOpening: true)
        ->openWhenClosed('ai-connect.sign-in.other', $words['open']['ways'], beforeOpening: true)
        ->openWhenClosed('ai-connect.sign-in.own', $words['open']['ways'], beforeOpening: true)
        ->openWhenClosed('ai-connect.token', $words['open']['keys'], beforeOpening: true)
        ->openWhenClosed('ai-connect.register', $words['open']['keys'], beforeOpening: true)
        ->openWhenClosed('ai-connect.revoke', $words['open']['keys'], beforeOpening: true),

    (new View)->namespace('ai-connect', __DIR__.'/resources/views')
        ->slot('settings.tabs', 'ai-connect::parts.tab')
        ->slot('course.access', 'ai-connect::slots.course')
        ->slot('legal.privacy.after', 'ai-connect::parts.privacy')
        ->icons('ai-connect', [
            'plug' => 'M9 3v5M15 3v5M6 8h12v3a6 6 0 0 1-12 0zM12 17v4',
            'pause' => 'M8 5v14M16 5v14',
        ]),

    (new Livewire)->component('forumwright-ai-connect-course', CourseSwitch::class),

    new Locales(__DIR__.'/resources/lang', 'ai-connect'),

    (new Admin)->page(Overview::class),

    (new Permission)->add(Allowed::CONNECT, $words['right'][0], $words['right'][1], section: 'Taking part'),

    (new Notification)->kind('connected', label: 'ai-connect::page.kind.0', lines: Words::class, help: 'ai-connect::page.kind.1', icon: 'shield', color: '#b0185b', soon: true),

    (new Schedule)->add(function (Scheduler $schedule) {
        $schedule->call(fn () => app(Tidy::class)())->dailyAt('04:20')->name('forumwright-ai-connect-tidy')->withoutOverlapping(30);
    }),

    (new PersonalData)->declare(MembersData::declare(...)),

    new MembersData,

    new Fresh,

    new Account,
];
