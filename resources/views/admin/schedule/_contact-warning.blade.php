{{-- Peringatan merah di kartu hari: reservasi aktif pada sesi/hari yang ditutup perlu dihubungi. --}}
<p class="flex items-start gap-1.5 {{ $size ?? 'text-[11px]' }} font-medium leading-snug text-red-700">
    <svg class="mt-px h-3.5 w-3.5 shrink-0" viewBox="0 0 16 16" fill="none" aria-hidden="true">
        <circle cx="8" cy="8" r="6.25" stroke="currentColor" stroke-width="1.5" />
        <path d="M8 4.75v3.75" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
        <circle cx="8" cy="10.9" r="0.85" fill="currentColor" />
    </svg>
    <span>{{ $count }} reservasi perlu dihubungi</span>
</p>
