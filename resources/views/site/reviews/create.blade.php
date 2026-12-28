
<x-site-layout title="Tulis ulasan" :wizard="true">
    <div class="flex min-h-[calc(100vh-72px)] items-center justify-center px-4 py-12">
        <section class="w-full max-w-[640px] rounded-[40px] border border-line bg-sunken p-6 sm:p-12">
            <p class="text-overline font-bold uppercase text-ink-secondary">Ulasan</p>
            <h1 class="mt-2 font-serif text-[44px] leading-[1.1] tracking-[-0.01em] text-ink sm:text-[56px]">How was your <em class="block">{{ $reservation->service_type === 'omakase' ? 'sitting?' : 'visit?' }}</em></h1>
            <p class="mt-2 text-sm text-ink-secondary">
                {{ $reservation->service_type === 'omakase' ? 'Omakase session' : 'Daily café' }} · {{ $reservation->date->locale('id')->translatedFormat('D, j M Y') }}
            </p>

            <form method="POST" action="{{ route('site.reviews.store') }}" class="mt-6 flex flex-col gap-6" x-data="{ rating: {{ (int) old('rating') }}, hover: 0 }">
                @csrf
                <input type="hidden" name="reservation_id" value="{{ $reservation->id }}">

                {{-- Rating --}}
                <fieldset>
                    <legend class="text-overline font-bold uppercase text-ink-secondary">Rating</legend>
                    <div class="mt-2 flex gap-1" @mouseleave="hover = 0">
                        @for ($i = 1; $i <= 5; $i++)
                            <label class="cursor-pointer rounded-lg p-1 text-ink focus-within:ring-2 focus-within:ring-espresso" @mouseenter="hover = {{ $i }}">
                                <input type="radio" name="rating" value="{{ $i }}" x-model.number="rating" class="sr-only" @checked((int) old('rating') === $i)>
                                <span class="sr-only">{{ $i }} bintang</span>
                                <svg class="size-8" viewBox="0 0 24 24" fill="none" :fill="(hover || rating) >= {{ $i }} ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.25" stroke-linejoin="round" aria-hidden="true"><path d="m12 2.5 2.9 6.4 7 .7-5.3 4.6 1.6 6.8L12 17.4 5.8 21l1.6-6.8L2.1 9.6l7-.7L12 2.5Z" /></svg>
                            </label>
                        @endfor
                    </div>
                    @error('rating')
                        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                    @enderror
                </fieldset>

                {{-- Cerita --}}
                <div>
                    <label for="body" class="text-label font-medium text-ink">Ceritakan pengalamanmu</label>
                    <textarea id="body" name="body" rows="5" maxlength="1000"
                              class="mt-2 w-full rounded-[32px] border-line bg-page px-4 py-4 text-sm text-ink placeholder:text-ink-secondary focus:border-espresso focus:ring-espresso"
                              placeholder="Kopi, suasana ruangan, atau topik obrolan yang kamu ingat (minimal 10 karakter).">{{ old('body') }}</textarea>
                    @error('body')
                        <p class="mt-1 text-sm text-danger">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Tampilkan nama depan --}}
                <label class="flex items-center gap-3 text-sm text-ink">
                    <input type="checkbox" name="show_first_name" value="1" class="size-5 rounded border-line-strong bg-transparent text-espresso focus:ring-espresso"
                           @checked(old('show_first_name', true))>
                    Tampilkan nama depan saya di website
                </label>

                <div class="flex flex-wrap gap-3">
                    <button class="rounded-full bg-espresso px-6 py-3 text-sm text-ink-inverse transition hover:opacity-90">Kirim ulasan</button>
                    <a href="{{ route('site.reviews.mine') }}" class="rounded-full px-6 py-3 text-sm text-ink transition hover:bg-surface">Nanti saja</a>
                </div>
            </form>
        </section>
    </div>
</x-site-layout>
