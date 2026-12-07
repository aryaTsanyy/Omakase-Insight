{{-- Status Badge admin (Figma: Status Badge 67:1086). tone: solid (Lunas), danger (Belum lunas), muted (Menunggu), success (Kode valid), outline, off. --}}
@props(['tone' => 'muted'])
<span {{ $attributes->class([
    'inline-flex items-center whitespace-nowrap rounded-full border px-3 py-1 text-label font-medium',
    'border-inverse bg-inverse text-ink-inverse' => $tone === 'solid',
    'border-danger text-danger' => $tone === 'danger',
    'border-line bg-sunken text-ink-secondary' => $tone === 'muted',
    'border-success text-success' => $tone === 'success',
    'border-line-strong text-ink' => $tone === 'outline',
    'border-line text-ink-disabled line-through decoration-1' => $tone === 'off',
]) }}>{{ $slot }}</span>
