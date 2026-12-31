{{-- For everybody, also who never connects an app: other members' apps can read what they post. --}}
<section class="fw-card ai-card" aria-labelledby="ai-mine"><h2 id="ai-mine">{{ __('ai-connect::page.my_posts.title') }}</h2>
    <p class="ai-mu">{{ __('ai-connect::page.my_posts.'.($me->ai_posts ? 'on' : 'off')) }}</p>
    <form method="POST" action="{{ route('ai-connect.my-posts') }}" class="ai-acts">@csrf<input type="hidden" name="on" value="{{ $me->ai_posts ? 0 : 1 }}"><x-fw::button type="submit" look="ghost" size="small" :icon="$me->ai_posts ? 'eye-off' : 'eye'">{{ __('ai-connect::page.my_posts.'.($me->ai_posts ? 'turn_off' : 'turn_on')) }}</x-fw::button></form></section>
