{{-- In a member's settings, beside core's own tabs. For everybody: here they keep their posts out of other people's apps, too. --}}
@php $on = request()->routeIs('ai-connect.own'); @endphp
@if ($on || auth()->user()?->hasVerifiedEmail())<a href="{{ route('ai-connect.own') }}" @if ($on) aria-current="page" @endif class="flex-auto whitespace-nowrap rounded-full px-3.5 py-2 text-center no-underline {{ $on ? 'bg-fw-text text-fw-surface' : 'text-fw-muted hover:text-fw-text' }}">{{ __('ai-connect::page.tab') }}</a>@endif
