@extends('forumwright::layouts.app', ['title' => __('ai-connect::page.not_me.title'), 'noindex' => true])
@include('ai-connect::parts.files')

@section('content')
@php $over = $c->ended_at !== null; $with = ['app' => $c->isSure() ? $c->name : __('ai-connect::page.not_me.'.($c->isOnAComputer() ? 'here' : 'unknown'), ['app' => $c->name, 'place' => $c->host]), 'site' => $site, 'day' => $day]; @endphp
<div class="ai is-small">
    <section class="ai-band is-low"><div class="ai-lede"><h1>{{ __('ai-connect::page.not_me.'.($over ? 'over' : 'title')) }}</h1></div></section>
    <div class="ai-body"><section class="fw-card ai-card">
        @if ($over)
            <p dir="auto">{{ __('ai-connect::page.not_me.ended', $with) }}</p>
            @if ($now)<p>{{ __('ai-connect::page.not_me.password') }}</p>@endif
            <div class="ai-acts">@if ($now)<x-fw::button :href="route('forumwright.settings.email')">{{ __('ai-connect::page.not_me.new_password') }}</x-fw::button>@else<x-fw::button :href="route('ai-connect.own')">{{ __('ai-connect::page.stop.back') }}</x-fw::button>@endif</div>
        @else
            <p dir="auto">{{ __('ai-connect::page.not_me.text', $with) }}</p>
            <form method="POST" class="ai-acts">@csrf<x-fw::button type="submit">{{ __('ai-connect::page.not_me.end') }}</x-fw::button><x-fw::button look="ghost" :href="route('ai-connect.own')">{{ __('ai-connect::page.not_me.mine') }}</x-fw::button></form>
        @endif
    </section></div>
</div>
@endsection
