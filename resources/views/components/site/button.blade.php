{{-- Tombol pil homepage (Figma: Button). variant: primary, outline, light (di atas gelap), outline-light. --}}
@props(['href', 'variant' => 'outline'])

<a href="{{ $href }}" {{ $attributes->class([
    'inline-flex items-center justify-center whitespace-nowrap rounded-full border px-6 py-3 text-sm transition',
    'border-espresso bg-espresso text-ink-inverse hover:opacity-90' => $variant === 'primary',
    'border-espresso text-ink hover:bg-espresso hover:text-ink-inverse' => $variant === 'outline',
    'border-roast-text bg-roast-text text-ink hover:opacity-90' => $variant === 'light',
    'border-roast-text/70 text-roast-text hover:bg-roast-text hover:text-ink' => $variant === 'outline-light',
]) }}>{{ $slot }}</a>
