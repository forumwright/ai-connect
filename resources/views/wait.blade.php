@extends('forumwright::layouts.app', ['title' => __('ai-connect::page.wait.title'), 'noindex' => true])
@include('ai-connect::parts.files')

{{-- It asks again by itself, by a header of the answer: that also works without JavaScript. --}}
@section('content')
<div class="ai is-small">
    <section class="ai-band is-low"><div class="ai-lede"><h1>{{ __('ai-connect::page.wait.title') }}</h1></div></section>
    <div class="ai-body"><section class="fw-card ai-card" role="status"><p dir="auto">{{ __('ai-connect::page.wait.text', ['place' => $place]) }}</p><p class="ai-mu">{{ __('ai-connect::page.wait.long') }}</p></section></div>
</div>
@endsection
