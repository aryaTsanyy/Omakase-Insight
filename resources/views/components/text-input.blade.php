@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-xl border-line bg-surface text-ink placeholder:text-ink-disabled focus:border-espresso focus:ring-1 focus:ring-espresso']) }}>
