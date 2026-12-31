<?php

// The owner's page: Extensions › AI Connect.
return [
    'title' => 'AI Connect',
    'hero' => [
        'on' => 'Members ask their own AI app about your community.', 'off' => 'Nobody may connect an app yet. You decide that below.',
        'members' => '{1} member connected|[0,*] members connected', 'asked' => '{1} question this week|[0,*] questions this week', 'fast' => 'for an answer', 'seconds' => ':n s',
    ],
    'quiet' => '{1} An app has its key, and nothing it asks comes through. Press “Try it” under “Does your hosting go along?”: it says what’s in the way.|[2,*] :n apps have their keys, and nothing they ask comes through. Press “Try it” under “Does your hosting go along?”: it says what’s in the way.',
    'who' => [
        'title' => 'Who may use it',
        'switch' => 'Members may connect an AI app', 'help' => 'It reads as them, and can never do more than they can. Off, their apps get no answers until it’s on again. Owners always may.',
        'some' => 'Right now only for: :roles.', 'roles' => 'Decide it for each role', 'not_you' => 'Whoever may change roles decides this.',
        'now_on' => 'Members may connect an app now', 'now_off' => 'Members’ apps get no answers anymore',
    ],
    'apps' => [
        'title' => 'Which apps',
        'claude' => ['Claude', 'Checked: it returns to claude.ai, or to the member’s own computer'],
        'chatgpt' => ['ChatGPT', 'Checked: it returns to chatgpt.com'],
        'others' => ['Other apps', 'Members are told that we don’t know it'],
    ],
    'knows' => [
        'title' => 'What it knows about',
        'help' => 'Always the same as the member sees on the website.',
        'talk' => ['Discussions and groups', 'Without anybody who keeps their posts out of AI'],
        'guides' => ['Guides and courses', 'Each course’s owner decides about its lessons'],
        'out' => 'You keep these out', 'out_help' => 'No app reads anything there, also not for you. It counts from the next question.',
        'find' => 'Keep a place out', 'find_help' => 'A topic, a group or a section of the guides. What’s below it goes along.', 'nothing' => 'Nothing here has that name.', 'keep' => 'Keep out', 'let' => 'Let apps read it',
        'kinds' => ['tag' => 'Topic', 'group' => 'Group', 'section' => 'Guides'], 'gone' => 'something that isn’t there anymore', 'closed' => 'a group you can’t see',
        'not' => ['Never', 'Private messages, reports, hidden posts, what others learn in a course'],
    ],
    'host' => [
        'title' => 'Does your hosting go along?', 'help' => 'Your browser asks the way an app would.', 'do' => 'Try it', 'again' => 'Try again', 'busy' => 'Asking …',
        'https' => ['The address is safe to use', 'Apps on the web only connect to an address that begins with https://. Ask your hosting for a certificate: most give one for free.'],
        'answers' => ['The address answers', 'Something in front of your site answers instead of Forumwright. Ask your hosting to let POST requests to this address through: :address'],
        'key' => ['Signing in gets through', 'Your hosting takes the key out of requests, so every app would be told to sign in again and again. Ask your hosting to pass on the “Authorization” header. On Apache that’s the line “CGIPassAuth On”.'],
        'way' => ['Apps find the way in by themselves', 'Your hosting answers at “/.well-known” by itself. Some apps find another way, others may not. Ask your hosting to hand this address on to your site: :address'],
        'broken' => 'It didn’t answer at all. Check your connection, then try again.',
        'came' => 'An app on the web came through', 'not_came' => 'No app on the web has come through yet',
        'came_help' => 'Whether your firewall lets the AI companies in, only a real app can show. Connect one yourself, and look here again.',
    ],
    'fails' => [
        'title' => 'What got no answer', 'help' => 'In the last seven days.', 'none' => 'Every question got an answer.',
        'why' => [
            'broke' => 'Something went wrong on our side. The number in the site’s log says what.', 'many' => 'Too many questions at once', 'right' => 'The member may not use it (anymore)', 'paused' => 'The member had paused it',
            'kept' => 'In a place you keep out', 'reads' => 'The app may only read', 'paid' => 'The course’s owner hasn’t allowed it', 'other' => 'Asked for something that isn’t there, or in a way that doesn’t work',
        ],
    ],
    'sees' => [
        'title' => 'What you see, and what not',
        'yes' => 'How many use it, how fast it is, and what fails', 'no' => 'Never what somebody asked, or who asked it', 'limit' => 'Each member may ask :minute questions a minute and :day a day, with all their apps together',
    ],
];
