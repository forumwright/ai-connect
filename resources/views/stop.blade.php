@extends('forumwright::layouts.app', ['title' => __('ai-connect::page.stop.title'), 'noindex' => true])
@include('ai-connect::parts.files')

@section('content')
<div class="ai is-small">
    <section class="ai-band is-low"><div class="ai-lede"><h1>{{ __('ai-connect::page.stop.title') }}</h1></div></section>
    <div class="ai-body"><section class="fw-card ai-card"><p>{{ __("ai-connect::page.stop.$why") }}</p>@isset($more)<p class="ai-mu">{{ $more }}</p>@endisset<div class="ai-acts"><x-fw::button :href="route('ai-connect.own')">{{ __('ai-connect::page.stop.back') }}</x-fw::button></div></section></div>
</div>
{{-- Livewire adds its scripts by itself only to pages that answer 200. Without them the bell and the messages at the top don't open. --}}
@livewireScripts
@endsection
