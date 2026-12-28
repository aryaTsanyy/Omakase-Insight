<section class="px-4 pb-16 sm:px-6 lg:pb-28" aria-labelledby="rules-title">
    <div class="mx-auto max-w-[1216px]">
        <h2 id="rules-title" class="text-overline font-bold uppercase text-ink-secondary">House rules</h2>
        <ol class="mt-12 grid gap-10 sm:grid-cols-2 lg:mt-16 lg:grid-cols-4 lg:gap-8" data-reveal="li">
            @foreach ([
                ['Arrive on time.', 'Omakase sittings start together. We hold your seat for 10 minutes.'],
                ['Phones face down.', 'During omakase, the bar is for the people at it. Photos are welcome.'],
                ['Say hello.', 'Strangers at the long counter usually don’t stay strangers.'],
                ['Keep it soft.', 'Calls happen outside, headphones on for meetings.'],
            ] as [$title, $text])
                <li class="border-t border-line pt-3" data-line>
                    <span class="font-serif text-[56px] italic leading-none text-ink-secondary" aria-hidden="true">0{{ $loop->iteration }}</span>
                    <h3 class="mt-4 font-serif text-[32px] leading-[1.1] text-ink">{{ $title }}</h3>
                    <p class="mt-3 text-base text-ink-secondary">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
        <p class="mt-14 text-center text-[32px] text-ink" lang="ja" aria-hidden="true">お任せ</p>
    </div>
</section>
