{{--
    Judul section homepage (Figma: Section heading). Baris pertama tegak, baris kedua miring dan menjorok.
    Slot (opsional) tampil di kanan: teks pengantar, angka, atau tombol.
--}}
@props(['overline' => null, 'title', 'italic' => null, 'dark' => false, 'id' => null])

<div {{ $attributes->class('flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between lg:gap-16') }}>
    <div>
        @if ($overline)
            <p @class(['mb-4 text-overline font-bold uppercase', 'text-roast-muted' => $dark, 'text-ink-secondary' => ! $dark])>{{ $overline }}</p>
        @endif
        <h2 @if ($id) id="{{ $id }}" @endif @class(['font-serif text-[40px] leading-[1.05] tracking-[-0.01em] sm:text-[56px]', 'text-roast-text' => $dark, 'text-ink' => ! $dark])>
            {{ $title }}
            @if ($italic)
                <em class="block pl-8 sm:pl-24">{{ $italic }}</em>
            @endif
        </h2>
    </div>
    @if ($slot->isNotEmpty())
        <div @class(['w-full max-w-[340px] shrink-0 text-base', 'text-roast-muted' => $dark, 'text-ink-secondary' => ! $dark])>{{ $slot }}</div>
    @endif
</div>
