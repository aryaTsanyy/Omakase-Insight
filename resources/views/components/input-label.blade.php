@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-label font-medium text-ink']) }}>
    {{ $value ?? $slot }}
</label>
