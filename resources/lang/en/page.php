<?php

return [
    'tab' => 'AI Connect',
    'title' => 'AI Connect',
    'app' => 'An app',
    'line' => 'Ask your own AI app about :site. It sees what you see.',

    'kind' => ['An AI app was connected', 'So you know right away if it wasn’t you'],
    'told' => [
        'text' => ':app can now read :site as you.',
        'unknown' => 'An app we don’t know can now read :site as you. It calls itself “:app” and is at :place.',
        'here' => 'An app on a computer can now read :site as you. It calls itself “:app”.',
        'subject' => 'An AI app was connected to your account. Wasn’t you?',
        'more' => 'If that was you, there’s nothing to do. If it wasn’t, press “Wasn’t me”. On the page that opens, one press ends it.',
        'button' => 'Wasn’t me',
    ],

    'rings' => ['week' => 'looked up this week', 'apps' => '{0} apps connected|{1} app connected|[2,*] apps connected', 'published' => 'published by itself'],

    'add' => [
        'title' => 'Which app do you use?',
        'again' => 'Connect another app',
        'claude' => ['Claude', 'Claude opens with everything filled in. You only press “Add”, and then come back here to sign in.', 'Add to Claude'],
        'chatgpt' => ['ChatGPT', 'ChatGPT has no button for this yet, so it’s two steps. It needs one of its paid plans.', 'On a computer: open chatgpt.com, then Plugins, then the plus, then “Add custom MCP server”', 'Paste this address and press Create'],
        'other' => ['Another app', 'Gemini, Mistral, Copilot, Cursor and most others can do this.', 'Look for “MCP” or “Connectors” in its settings', 'Paste this address there'],
        'copy' => 'Copy',
        'copied' => 'Copied',
        'address' => 'The address for AI apps',
        'not_allowed' => ['You can’t connect an AI app yet', 'Your community’s team decides who may. Ask them if you’d like to.'],
    ],
    'is' => [
        'read' => ['Read what you can read', 'Discussions, your groups, guides and your lessons'],
        'messages' => ['Never your private messages', 'Not for anybody’s app'],
        'publish' => ['Never publish, send or delete', 'There’s no way for an app to do that here'],
        'out' => ['Never posts that others keep out of AI', 'Nor quotes of them. You can still read them on the page'],
    ],

    'my_posts' => [
        'title' => 'What you post',
        'on' => 'AI may read it. Another member’s app can read what you post where that member can read it, and so can this community’s AI helper, if there is one.',
        'off' => 'Your posts stay out of AI, and so do quotes of them. Other members’ apps are told that somebody keeps their posts out, not that it’s you. What we can’t keep out: your words when somebody repeats them in a sentence of their own.',
        'turn_off' => 'Keep my posts out of AI', 'turn_on' => 'Let AI read my posts',
        'on_done' => 'AI may read your posts again.', 'off_done' => 'Your posts and quotes of them stay out of AI from now on. What an app has read before, it may still have.',
    ],

    'app_unknown' => 'An app we don’t know', 'app_calls' => 'It calls itself “:app” · :place', 'app_here' => 'On a computer',
    'app_line' => 'Connected on :day',
    'last' => 'last question :ago',
    'never_asked' => 'hasn’t asked anything yet',
    'ask_now' => 'Now ask it: “What did people on :site say about …?”',
    'pause' => ['Pause', 'It stays connected and gets no answers'],
    'go_on' => 'Go on',
    'paused' => 'Paused',
    'on' => 'Connected',
    'paused_done' => ':app is paused. It gets no answer until you say so.',
    'on_done' => ':app gets answers again, from its next question.',
    'disconnect' => ['Disconnect', 'Disconnect :app?', 'It gets no answer from now on. What it did stays here for :days days, for you alone.', 'Keep it'],
    'disconnected' => ':app is disconnected.',
    'try' => ['Try it', 'We ask the way your app would, and say what works.', 'Trying …'],
    'tried' => ['found' => 'The address answers', 'key' => 'Your sign-in gets through', 'reads' => 'It reads as you', 'publish' => 'It can’t publish anything', 'no' => 'It gets no answer', 'net' => 'We couldn’t reach the address. Try again in a moment.'],

    'did' => [
        'title' => 'What my assistant did',
        'none' => ['Nothing yet', 'As soon as your app asks something, you’ll read it here.'],
        'line' => 'Only you can see this. After :days days it’s gone.',
        'today' => 'Today', 'yesterday' => 'Yesterday',
        'search' => 'Looked for “:words”', 'search_new' => 'Looked for what’s new', 'search_by' => 'Looked for what :by wrote', 'search_by_words' => 'Looked for “:words” by :by', 'search_mine' => 'Looked for what you wrote', 'search_mine_words' => 'Looked for “:words” in what you wrote',
        'n' => '{0} Found nothing|{1} Found 1 place|[2,*] Found :n places',
        'fetch' => 'Read “:title”', 'fetch_gone' => 'Read something that isn’t there for you anymore', 'fetch_no' => 'Tried to read something it couldn’t find',
        'my_courses' => 'Looked at your courses', 'catch_up' => 'Looked up what you missed since :day', 'about_community' => 'Looked around', 'other' => 'Used “:tool”',
        'refused' => ['paused' => 'Got no answer: paused', 'right' => 'Got no answer: not allowed here', 'reads' => 'Got no answer: it may only read', 'many' => 'Got no answer: too many questions at once', 'broke' => 'Got no answer: something went wrong on our side', 'paid' => 'Got no answer: the instructor hasn’t allowed it', 'kept' => 'Got no answer: the team keeps that place out of AI apps', 'other' => 'Got no answer: it asked in a way that doesn’t work'],
        'older' => 'Show older ones',
    ],

    'course' => [
        'title' => 'AI apps may read the lessons',
        'on' => 'A student can ask their own Claude or ChatGPT about this course.',
        'off' => 'A student’s app sees what the course’s page shows, and none of the lessons.',
        'off_costs' => 'Off until you turn it on, because this course costs something. A student’s app sees what the course’s page shows, and none of the lessons.',
        'what' => 'It gets the text of the lessons that are open to that student, and nothing else: no videos, no files, no other students, no drafts. What it has read is with the company behind it and can’t be taken back.',
    ],

    'connect' => [
        'title' => 'Let :app in?', 'this' => 'this app',
        'as' => 'It will read :site as you, :name (@:handle).',
        'sure' => ['It’s really :app.', 'It returns to :place. We can’t see whose :app account this is, so it has to be yours. Only go on if you started this yourself a moment ago.'],
        'here' => ['An app on this computer.', 'It calls itself “:app”. Only go on if you started this yourself a moment ago.'],
        'other' => ['We don’t know this app.', 'It calls itself “:app” and returns to :place. Only go on if you started this yourself a moment ago, and trust it.'],
        'other_nameless' => 'It gave no name, and returns to :place. Only go on if you started this yourself a moment ago, and trust it.',
        'sent' => 'What it asks for is sent to the company behind it. You can pause or disconnect it at any time.',
        'yes' => 'Let it in', 'no' => 'Not now',
        'password' => 'Your password', 'password_why' => 'So nobody else can let an app in while you’re away from your screen.', 'password_wrong' => 'That isn’t your password.',
        'password_none' => 'Your account has no password you know yet. Sign out and in again, then begin again in the app.',
    ],
    'not_me' => [
        'title' => 'Wasn’t that you?', 'over' => 'It’s over',
        'text' => ':app was let in on :day, and can read :site as you.', 'unknown' => 'An app that calls itself “:app”, at :place,', 'here' => 'An app on a computer that calls itself “:app”',
        'end' => 'Wasn’t me: end it', 'mine' => 'That was me',
        'ended' => ':app was let in on :day. It can’t read :site anymore.',
        'password' => 'Somebody was signed in as you when they let it in. So choose a new password now: that also signs them out.', 'new_password' => 'Choose a new password',
    ],
    'wait' => [
        'title' => 'One moment', 'text' => 'We’re looking up who’s asking. It says it’s from :place.', 'long' => 'This takes a few seconds, on some communities up to a minute. The page goes on by itself.',
    ],
    'stop' => [
        'title' => 'That didn’t work',
        'app' => 'This app didn’t say who it is, so we can’t let it in. Begin again in the app itself. If it happens again, remove the connection there and add it anew.',
        'unknown' => 'We couldn’t find out who this app is, so we can’t let it in. Try it again in a few minutes. If the app offers another way to sign in, like “dynamic registration”, that one may work.',
        'return' => 'This app wants to return to an address that doesn’t belong to it. We stopped here to be safe. Begin again in the app itself.',
        'wrong' => 'We don’t know this app, and it asked in a way that can’t be right. We stopped here to be safe. If you started this yourself, tell whoever makes the app:',
        'late' => 'This page was open for too long. Begin again in the app itself.',
        'twice' => 'This was answered already. If your app isn’t connected, begin again in the app itself.',
        'right' => 'Your community’s team decides who may connect an AI app, and hasn’t allowed it for you. Ask them if you’d like to.',
        'many' => 'You have as many apps connected as there can be. Disconnect one you don’t use anymore, then try again.',
        'back' => 'Your AI apps',
    ],

    'privacy' => [
        'title' => 'AI apps of members',
        'text' => 'Members can connect an AI app of their own. It reads this community as they do, so it can read what you post where they can read it. What it reads is sent to the company behind that app, with your name on it, as on the page. It never gets private messages, email addresses, or posts of members who keep theirs out of AI, nor quotes of those. If somebody repeats your words in a sentence of their own, we can’t tell. You can do that under Settings, AI Connect, also if you never connect an app.',
        'yours' => 'If you connect an app, we keep which one and since when, and for 30 days what it looked up. Only you can read that. The community’s team sees that you connected an app, not what it asks.',
    ],
];
