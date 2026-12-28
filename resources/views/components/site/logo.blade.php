{{-- Logo mark + wordmark --}}
@props(['inverse' => false])

<div {{ $attributes->class(['flex items-center gap-3', 'invert' => $inverse]) }}>
    <img src="{{ asset('images/brand/logo-mark.svg') }}" alt="" width="34" height="34" class="size-[34px]">
    <img src="{{ asset('images/brand/logo-wordmark.svg') }}" alt="Omakase Insight" width="74" height="31.4844" class="h-[31.484px] w-[74px]">
</div>
