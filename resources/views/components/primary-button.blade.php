<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center rounded-full border border-espresso bg-espresso px-6 py-3 text-sm text-ink-inverse transition hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-espresso focus:ring-offset-2']) }}>
    {{ $slot }}
</button>
