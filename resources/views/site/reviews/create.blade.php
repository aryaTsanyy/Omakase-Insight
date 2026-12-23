<x-site-layout>
    <section class="mx-auto max-w-xl px-4 py-8 sm:py-12">
        <h1 class="text-2xl font-semibold text-stone-900">Tulis ulasan</h1>
        <p class="mt-1 text-stone-600">
            {{ $reservation->service_type === 'omakase' ? 'Omakase session' : 'Daily café' }},
            {{ \Carbon\Carbon::parse($reservation->date)->locale('id')->translatedFormat('d F Y') }}
        </p>

        <form method="POST" action="{{ route('site.reviews.store') }}" class="mt-8 space-y-6">
            @csrf
            <input type="hidden" name="reservation_id" value="{{ $reservation->id }}">

            {{-- Rating --}}
            <fieldset>
                <legend class="text-sm font-medium text-stone-800">Rating</legend>
                <div class="mt-2 flex flex-wrap gap-x-5 gap-y-3">
                    @for ($i = 1; $i <= 5; $i++)
                        <label class="flex items-center gap-2 py-1 text-stone-700">
                            <input type="radio" name="rating" value="{{ $i }}" @checked((int) old('rating') === $i)>
                            {{ $i }} <span class="text-amber-500">★</span>
                        </label>
                    @endfor
                </div>
                @error('rating')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </fieldset>

            {{-- Cerita --}}
            <div>
                <label for="body" class="text-sm font-medium text-stone-800">Ceritakan pengalamanmu</label>
                <textarea id="body" name="body" rows="6" maxlength="1000"
                          class="mt-2 w-full rounded-md border-stone-300"
                          placeholder="Minimal 10 karakter">{{ old('body') }}</textarea>
                @error('body')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Tampilkan nama depan --}}
            <label class="flex items-center gap-2 text-sm text-stone-700">
                <input type="checkbox" name="show_first_name" value="1"
                       @checked(old('show_first_name', true))>
                Tampilkan nama depan saya di ulasan
            </label>

            <button class="w-full rounded-md bg-stone-900 px-5 py-2.5 text-white hover:bg-stone-700 sm:w-auto">
                Kirim ulasan
            </button>
        </form>
    </section>
</x-site-layout>
