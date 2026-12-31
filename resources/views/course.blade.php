<div class="mt-4 rounded-2xl border border-fw-line p-4">
    <x-fw::switch wire:model.live="reads" :label="__('ai-connect::page.course.title')" :help="__('ai-connect::page.course.'.($reads ? 'on' : ($costs ? 'off_costs' : 'off')))" />
    <p class="fw-help mt-2">{{ __('ai-connect::page.course.what') }}</p>
</div>
