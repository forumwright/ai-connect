@extends('forumwright::layouts.app', ['title' => __('ai-connect::page.title'), 'noindex' => true])
@include('ai-connect::parts.files')

@section('content')
@php $has = $apps->isNotEmpty() || $days !== []; $day = fn ($at): string => \Forumwright\Members\Zones::reader($at)->isoFormat('LL'); @endphp
<div class="ai">
    @include('forumwright::settings.nav')
    <section class="ai-band">
        <div class="ai-lede"><h1>{{ __($has ? 'ai-connect::page.did.title' : 'ai-connect::page.title') }}</h1><p>{{ $has ? __('ai-connect::page.did.line', ['days' => \Forumwright\AiConnect\Tidy::DAYS]) : __('ai-connect::page.line', ['site' => $site]) }}</p></div>
        @if ($has)
            <ul class="ai-rings">
                <li style="--p: {{ min(100, 4 + $week) }}; --r: #ff7fb0"><b>{{ \Illuminate\Support\Number::format($week, locale: app()->getLocale()) }}</b>{{ __('ai-connect::page.rings.week') }}</li>{{-- look: rings on the dark band --}}
                <li style="--p: {{ min(100, 4 + $apps->count() * 25) }}; --r: #ffc56b"><b>{{ $apps->count() }}</b>{{ trans_choice('ai-connect::page.rings.apps', $apps->count()) }}</li>{{-- look: the same --}}
                <li style="--p: 3; --r: #6fdc9b"><b>0</b>{{ __('ai-connect::page.rings.published') }}</li>{{-- look: the same. Always 0: there is no way for an app to publish --}}
            </ul>
        @endif
    </section>

    <div @class(['ai-body', 'is-two' => $has])>
        @if ($has)
            <section class="fw-card ai-card" aria-labelledby="ai-did"><h2 id="ai-did" class="sr-only">{{ __('ai-connect::page.did.title') }}</h2>
                @forelse ($days as $name => $lines)
                    <h3 class="ai-day">{{ $name }}</h3>
                    <ul class="ai-lines">@foreach ($lines as $l)<li><i @class(['ai-dot', 'is-no' => $l['no']])><x-fw::icon :name="$l['icon']" size="17" /></i><span>@if ($l['url'] !== null)<a href="{{ $l['url'] }}" dir="auto">{{ $l['text'] }}</a>@else<span dir="auto">{{ $l['text'] }}</span>@endif<small>{{ $l['more'] === null ? $l['at'] : $l['more'].' · '.$l['at'] }}</small></span></li>@endforeach</ul>
                @empty
                    <x-fw::empty icon="search" :title="__('ai-connect::page.did.none.0')" :text="__('ai-connect::page.did.none.1')" />
                @endforelse
                @if ($older !== null)<p class="ai-older"><x-fw::button look="ghost" size="small" :href="route('ai-connect.own', ['before' => $older])">{{ __('ai-connect::page.did.older') }}</x-fw::button></p>@endif
            </section>
        @endif
        <div class="ai-side">
            @foreach ($apps as $app)
                @php $unknown = $app->app === \Forumwright\AiConnect\SignIn\Apps::OTHER; $place = $app->isOnAComputer() ? __('ai-connect::page.app_here') : $app->host; $nothing = $app->paused_at === null && in_array($app->id, $quiet, true); @endphp
                <section class="fw-card ai-card" aria-labelledby="ai-app-{{ $app->id }}">
                    <div class="ai-app"><i @class(['ai-dot', 'is-ok' => $app->paused_at === null && ! $nothing])><x-fw::icon :name="$app->paused_at === null ? 'ai-connect:plug' : 'ai-connect:pause'" size="19" /></i>
                        <div><h2 id="ai-app-{{ $app->id }}" dir="auto">{{ $unknown ? __('ai-connect::page.app_unknown') : $app->name }}</h2><small dir="auto">{{ $unknown ? __('ai-connect::page.app_calls', ['app' => $app->name, 'place' => $place]) : $place }}</small></div><x-fw::badge :tone="$app->paused_at === null && ! $nothing ? 'ok' : 'neutral'">{{ __($nothing ? 'ai-connect::page.quiet.0' : ($app->paused_at === null ? 'ai-connect::page.on' : 'ai-connect::page.paused')) }}</x-fw::badge></div>
                    <p class="ai-mu">{{ __('ai-connect::page.app_line', ['day' => $day($app->made_at)]) }}, {{ $app->asked_at === null ? __('ai-connect::page.never_asked') : __('ai-connect::page.last', ['ago' => $app->asked_at->diffForHumans()]) }}</p>
                    @if ($nothing)<p class="ai-now" role="status"><x-fw::icon name="warning" size="18" /><span>{{ __('ai-connect::page.quiet.1', ['app' => $unknown ? __('ai-connect::page.connect.this') : $app->name]) }}</span></p>
                    @elseif ($app->asked_at === null)<p class="ai-now"><x-fw::icon name="chat" size="18" /><span>{{ __('ai-connect::page.ask_now', ['site' => $site]) }}</span></p>@endif
                    <div class="ai-acts">
                        <x-fw::button look="ghost" size="small" data-ai-try="{{ route('ai-connect.try', $app->id) }}" aria-describedby="ai-try-{{ $app->id }}">{{ __('ai-connect::page.try.0') }}</x-fw::button>
                        <form method="POST" action="{{ route('ai-connect.pause', $app->id) }}">@csrf<input type="hidden" name="on" value="{{ $app->paused_at === null ? 0 : 1 }}"><x-fw::button type="submit" look="ghost" size="small">{{ $app->paused_at === null ? __('ai-connect::page.pause.0') : __('ai-connect::page.go_on') }}</x-fw::button></form>
                        <x-fw::button look="quiet" size="small" data-fw-open="ai-end-{{ $app->id }}">{{ __('ai-connect::page.disconnect.0') }}</x-fw::button>
                    </div>
                    <p id="ai-try-{{ $app->id }}" class="ai-mu">{{ __('ai-connect::page.try.1') }}</p>
                    <ul class="ai-lines ai-tried" role="status" hidden></ul>
                    <x-fw::dialog :id="'ai-end-'.$app->id" :title="__('ai-connect::page.disconnect.1', ['app' => $unknown ? __('ai-connect::page.connect.this') : $app->name])">
                        {{ __('ai-connect::page.disconnect.2', ['days' => \Forumwright\AiConnect\Tidy::DAYS]) }}
                        <x-slot:actions><x-fw::button look="quiet" data-fw-dismiss>{{ __('ai-connect::page.disconnect.3') }}</x-fw::button>
                            <form method="POST" action="{{ route('ai-connect.disconnect', $app->id) }}">@csrf<x-fw::button type="submit" look="danger">{{ __('ai-connect::page.disconnect.0') }}</x-fw::button></form></x-slot:actions>
                    </x-fw::dialog>
                </section>
            @endforeach
            @if ($may)
                <section class="fw-card ai-card" aria-labelledby="ai-add"><h2 id="ai-add">{{ __($apps->isEmpty() ? 'ai-connect::page.add.title' : 'ai-connect::page.add.again') }}</h2>@include('ai-connect::parts.add')</section>
            @else
                <section class="fw-card ai-card"><h2>{{ __('ai-connect::page.add.not_allowed.0') }}</h2><p class="ai-mu">{{ __('ai-connect::page.add.not_allowed.1') }}</p></section>
            @endif
            @includeWhen($has, 'ai-connect::parts.my-posts')
        </div>
        @unless ($has)
            <div class="ai-side"><section class="fw-card ai-card ai-is"><ul class="ai-lines">
                @foreach (['read' => true, 'messages' => false, 'publish' => false, 'out' => false] as $what => $yes)<li><i @class(['ai-dot', 'is-ok' => $yes, 'is-no' => ! $yes])><x-fw::icon :name="$yes ? 'check' : 'close'" size="17" /></i><span>{{ __("ai-connect::page.is.$what.0") }}<small>{{ __("ai-connect::page.is.$what.1") }}</small></span></li>@endforeach
            </ul></section>
            @include('ai-connect::parts.my-posts')</div>
        @endunless
    </div>
    <template id="ai-words">@json(['trying' => __('ai-connect::page.try.2')] + __('ai-connect::page.tried'))</template>
    <template id="ai-yes"><li><i class="ai-dot is-ok"><x-fw::icon name="check" size="17" /></i><span></span></li></template>
    <template id="ai-no"><li><i class="ai-dot is-no"><x-fw::icon name="close" size="17" /></i><span></span></li></template>
</div>
@endsection
