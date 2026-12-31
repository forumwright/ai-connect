@extends('forumwright::layouts.app', ['title' => __('ai-connect::page.connect.title', ['app' => $app->headline()]), 'noindex' => true])
@include('ai-connect::parts.files')

@section('content')
@php $name = $app->name === '' ? __('ai-connect::page.app') : $app->name; $with = ['app' => $name, 'place' => $place]; @endphp
<div class="ai is-small">
    <section class="ai-band is-low"><div class="ai-lede"><h1 dir="auto">{{ __('ai-connect::page.connect.title', ['app' => $app->headline()]) }}</h1><p dir="auto">{{ __('ai-connect::page.connect.as', ['site' => $site, 'name' => $me->display_name, 'handle' => $me->handle]) }}</p></div></section>
    <div class="ai-body"><section class="fw-card ai-card">
        <p @class(['ai-who', 'is-sure' => $app->sure])><x-fw::icon :name="$app->sure ? 'shield' : 'warning'" size="20" /><span dir="auto">
            @if ($app->sure)<b>{{ __('ai-connect::page.connect.sure.0', $with) }}</b> {{ __('ai-connect::page.connect.sure.1', $with) }}
            @elseif ($here)<b>{{ __('ai-connect::page.connect.here.0') }}</b> {{ __('ai-connect::page.connect.here.1', $with) }}
            @else<b>{{ __('ai-connect::page.connect.other.0') }}</b> {{ $app->name === '' ? __('ai-connect::page.connect.other_nameless', $with) : __('ai-connect::page.connect.other.1', $with) }}@endif</span></p>
        <ul class="ai-lines">
            @foreach (['read' => true, 'messages' => false, 'publish' => false] as $what => $yes)<li><i @class(['ai-dot', 'is-ok' => $yes, 'is-no' => ! $yes])><x-fw::icon :name="$yes ? 'check' : 'close'" size="17" /></i><span>{{ __("ai-connect::page.is.$what.0") }}<small>{{ __("ai-connect::page.is.$what.1") }}</small></span></li>@endforeach
        </ul>
        <p class="ai-mu">{{ __('ai-connect::page.connect.sent') }}</p>
        <form method="POST" action="{{ route('ai-connect.answer') }}" class="ai-acts" data-ai-once>@csrf<input type="hidden" name="ticket" value="{{ $ticket }}">
            @if ($password)<div class="ai-pw"><label for="ai-pw">{{ __('ai-connect::page.connect.password') }}</label><input id="ai-pw" type="password" name="password" autocomplete="current-password" class="fw-input" aria-describedby="ai-pw-h" @if ($wrong) aria-invalid="true" @endif>
                <p id="ai-pw-h" @class(['ai-mu', 'is-bad' => $wrong])>{{ __('ai-connect::page.connect.password_'.($wrong ? 'wrong' : 'why')) }}</p></div>
            @elseif ($password === false)<p class="ai-pw">{{ __('ai-connect::page.connect.password_none') }}</p>@endif
            @if ($password !== false)<x-fw::button type="submit" name="answer" value="yes">{{ __('ai-connect::page.connect.yes') }}</x-fw::button>@endif<x-fw::button type="submit" look="ghost" name="answer" value="no">{{ __('ai-connect::page.connect.no') }}</x-fw::button></form>
    </section></div>
</div>
{{-- As on the page that says no: this one answers 422. --}}
@if ($wrong)@livewireScripts @endif
@endsection
