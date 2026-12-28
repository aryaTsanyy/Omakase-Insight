{{--
    Setlist Omakase musim ini di homepage (Jani). Variabel dari HomeController: $omakaseCourses (kategori omakase yang
    tampil, urut sort_order). Course terakhir diberi label "To close" seperti di Figma.
--}}
@if ($omakaseCourses->isEmpty())
    <p class="rounded-[32px] border border-white/15 bg-white/[.06] p-10 text-center text-base text-roast-muted">This season’s courses are being prepared. Come back soon.</p>
@else
    <ol class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($omakaseCourses as $course)
            <li class="flex min-h-[220px] flex-col justify-between gap-8 rounded-[32px] border border-white/15 bg-white/[.06] p-8 lg:min-h-[380px]">
                <p class="text-overline font-bold uppercase text-roast-muted">{{ $loop->last && $loop->count > 1 ? 'To close' : 'Cup '.$loop->iteration }}</p>
                <div>
                    <h3 class="font-serif text-[32px] leading-[1.1] text-roast-text">{{ $course->name }}</h3>
                    @if ($course->description)
                        <p class="mt-3 text-sm text-roast-muted">{{ $course->description }}</p>
                    @endif
                    @if ($details = collect([$course->brew_method, $course->bean_origin])->filter()->implode(' · ') ?: $course->tasting_notes)
                        <p class="mt-3 text-label font-medium text-roast-text">{{ $details }}</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ol>
@endif
