{{-- Pengantar Omakase + kartu musim ($season dari HomeController) --}}
<div>
    <x-site.heading overline="The omakase · Saturday & Sunday" title="Three guests. Three cups." italic="One conversation." dark>
        <p>Weekends at the bar. You don’t order: the brewer pours, you taste and talk.</p>
        <dl class="mt-6 grid grid-cols-2 gap-6">
            <div class="flex flex-col">
                <dt class="order-2 mt-1 text-overline font-bold uppercase text-roast-text">Seats at the bar</dt>
                <dd class="order-1 font-serif text-[32px] leading-none text-roast-text">3</dd>
                <dd class="order-3 mt-1 text-label">A real conversation with the brewer and two others.</dd>
            </div>
            <div class="flex flex-col">
                <dt class="order-2 mt-1 text-overline font-bold uppercase text-roast-text">Courses, this season only</dt>
                <dd class="order-1 font-serif text-[32px] leading-none text-roast-text">{{ $omakaseCourses->count() }}</dd>
                <dd class="order-3 mt-1 text-label">Cups and a dessert you won’t find on the café menu.</dd>
            </div>
        </dl>
    </x-site.heading>

    <div class="mt-16 flex flex-col gap-8 rounded-[32px] border border-white/15 bg-white/[.06] p-6 sm:flex-row sm:items-end sm:justify-between sm:p-10 lg:mt-20">
        <div>
            <p class="text-overline font-bold uppercase text-roast-muted">{{ $season['label'] }}</p>
            <p class="mt-3 font-serif text-[44px] italic leading-[1.05] sm:text-[56px]">{{ $season['name'] }}</p>
            <p class="mt-3 text-base text-roast-muted">{{ $season['tagline'] }}</p>
        </div>
        <div class="text-label sm:text-right">
            <p>{{ $season['from']->format('j M Y') }} – {{ $season['to']->format('j M Y') }}</p>
            @if ($season['day'])
                <p class="mt-1 text-roast-muted">Day {{ $season['day'] }} of {{ $season['days'] }}</p>
            @endif
        </div>
    </div>
</div>
