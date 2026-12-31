{{-- Which app, and how. Works without a script: the choice is three radio buttons, and the style shows what belongs to it. --}}
<div class="ai-add">
    <fieldset><legend class="sr-only">{{ __('ai-connect::page.add.title') }}</legend>
        @foreach (['claude', 'chatgpt', 'other'] as $i => $which)<label class="ai-pick"><input type="radio" name="ai-app" value="{{ $which }}" @checked($i === 0)><span>{{ __("ai-connect::page.add.$which.0") }}</span></label>@endforeach
    </fieldset>
    <div class="ai-how" data-of="claude"><p>{{ __('ai-connect::page.add.claude.1') }}</p><x-fw::button :href="$claude" icon="ai-connect:plug" target="_blank" rel="noopener">{{ __('ai-connect::page.add.claude.2') }}</x-fw::button></div>
    @foreach (['chatgpt', 'other'] as $which)
        <div class="ai-how" data-of="{{ $which }}"><p>{{ __("ai-connect::page.add.$which.1") }}</p>
            <ol><li>{{ __("ai-connect::page.add.$which.2") }}</li><li>{{ __("ai-connect::page.add.$which.3") }}</li></ol>
            <div class="ai-address"><label class="sr-only" for="ai-address-{{ $which }}">{{ __('ai-connect::page.add.address') }}</label><input id="ai-address-{{ $which }}" value="{{ $server }}" readonly dir="ltr"><x-fw::button look="ghost" size="small" icon="copy" data-ai-copy="{{ $server }}" :data-ai-copied="__('ai-connect::page.add.copied')">{{ __('ai-connect::page.add.copy') }}</x-fw::button></div></div>
    @endforeach
</div>
