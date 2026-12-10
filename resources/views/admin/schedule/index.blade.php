<x-admin-layout group="operasional" page="Jadwal buka" title="Jadwal buka">
    @php
        $timezone = 'Asia/Jakarta';
        $today = \Illuminate\Support\Carbon::today($timezone);
        $weekParam = request('week');

        try {
    $weekStart = $weekParam
        ? \Illuminate\Support\Carbon::parse($weekParam, $timezone)->startOfWeek(\Illuminate\Support\Carbon::MONDAY)
        : $today->copy()->startOfWeek(\Illuminate\Support\Carbon::MONDAY);
} catch (\Throwable) {
    $weekStart = $today->copy()->startOfWeek(\Illuminate\Support\Carbon::MONDAY);
}

$weekEnd = $weekStart->copy()->endOfWeek(\Illuminate\Support\Carbon::SUNDAY);

        $weekEnd = $weekStart->copy()->endOfWeek(\Carbon\Constants\UnitValue::SUNDAY);
        $prevWeek = $weekStart->copy()->subWeek()->toDateString();
        $nextWeek = $weekStart->copy()->addWeek()->toDateString();

        $shortDayNames = [
            1 => 'Sen',
            2 => 'Sel',
            3 => 'Rab',
            4 => 'Kam',
            5 => 'Jum',
            6 => 'Sab',
            7 => 'Min',
        ];

        $fullDayNames = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ];

        $cafeHoursByDay = collect($cafeHours ?? [])->keyBy(fn ($item) => (int) $item->day_of_week);
        $overridesByDate = collect($cafeHourOverrides ?? [])->keyBy(
            fn ($item) => \Illuminate\Support\Carbon::parse($item->date)->toDateString()
        );
        $sessionsByDate = collect($sessions ?? [])->groupBy(
            fn ($item) => \Illuminate\Support\Carbon::parse($item->date)->toDateString()
        );

        $todayStr = $today->toDateString();
        $todaySessions = $sessionsByDate->get($todayStr, collect());
        $todayActiveGuests = (int) $todaySessions->sum(fn ($s) => (int) ($s->active_reservations_count ?? 0));

        $weekDays = collect(range(0, 6))->map(fn (int $offset) => $weekStart->copy()->addDays($offset));
        $standardBatches = ['10:00', '12:30', '15:00'];

        $weekdaySample = $cafeHoursByDay->get(1);
        $weekendSample = $cafeHoursByDay->get(6);

        $weekdayHoursText = ($weekdaySample && $weekdaySample->is_closed)
            ? 'Tutup'
            : ($weekdaySample
                ? substr((string) $weekdaySample->open_time, 0, 5) . '–' . substr((string) $weekdaySample->close_time, 0, 5)
                : '08:00–19:00');

        $weekendHoursText = ($weekendSample && $weekendSample->is_closed)
            ? 'Tutup'
            : ($weekendSample
                ? substr((string) $weekendSample->open_time, 0, 5) . '–' . substr((string) $weekendSample->close_time, 0, 5)
                : '17:00–20:00');
    @endphp

    <div class="rounded-[24px] border border-line bg-[#FAF7F2] p-5 sm:p-8 shadow-sm space-y-6">
        {{-- Header Kartu Utama --}}
        <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl sm:text-3xl font-semibold tracking-tight text-ink">
                    Jadwal buka
                </h1>
                <p class="mt-1 text-xs sm:text-sm text-ink-secondary">
                    Omakase default buka. Jam Café mengikuti jam standar, ubah di hari yang berbeda.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                {{-- Tutup hari ini --}}
                <button
                    type="button"
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'close-today-modal')"
                    class="inline-flex items-center gap-2 rounded-full border border-red-200 bg-surface px-4 py-2 text-xs sm:text-sm font-medium text-red-700 hover:bg-red-50 transition"
                >
                    <span class="h-2 w-2 rounded-full bg-red-600"></span>
                    <span>Tutup hari ini</span>
                </button>

                {{-- Buka semua minggu ini --}}
                <button
                    type="button"
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'open-week-modal')"
                    class="inline-flex items-center gap-2 rounded-full border border-line bg-surface px-4 py-2 text-xs sm:text-sm font-medium text-ink hover:bg-sunken transition"
                >
                    <span>Buka semua minggu ini</span>
                </button>

                {{-- Switcher Rentang Minggu --}}
                <div class="inline-flex items-center rounded-full border border-line bg-surface p-1 text-xs sm:text-sm">
                    <a
                        href="{{ route('admin.schedule.index', ['week' => $prevWeek]) }}"
                        class="rounded-full px-2.5 py-1 text-ink-secondary hover:bg-sunken hover:text-ink transition"
                        title="Minggu sebelumnya"
                    >
                        &lsaquo;
                    </a>
                    <span class="px-3 py-1 font-medium text-ink whitespace-nowrap">
                        {{ $weekStart->locale('id')->translatedFormat('d M') }} &ndash; {{ $weekEnd->locale('id')->translatedFormat('d M Y') }}
                    </span>
                    <a
                        href="{{ route('admin.schedule.index', ['week' => $nextWeek]) }}"
                        class="rounded-full px-2.5 py-1 text-ink-secondary hover:bg-sunken hover:text-ink transition"
                        title="Minggu berikutnya"
                    >
                        &rsaquo;
                    </a>
                </div>
            </div>
        </div>

        {{-- Flash Message Sukses & Error --}}
        @if (session('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs sm:text-sm text-emerald-900">
                <span class="font-semibold">Berhasil:</span> {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-xs sm:text-sm text-red-900">
                <span class="font-semibold">Perhatian:</span> {{ session('error') }}
            </div>
        @endif

        {{-- Baris Ringkasan Aturan di Atas Grid --}}
        <div class="rounded-[20px] border border-line bg-surface px-4 py-3.5 sm:px-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-5 text-xs sm:text-sm">
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center rounded-full bg-espresso/10 px-2.5 py-0.5 text-xs font-semibold text-espresso">
                        Omakase
                    </span>
                    <span class="text-ink">
                        Sabtu &amp; Minggu &middot; 10:00, 12:30, 15:00 (3 kursi/sesi)
                    </span>
                </div>

                <span class="hidden sm:inline text-line">|</span>

                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center rounded-full bg-sunken px-2.5 py-0.5 text-xs font-semibold text-ink">
                        Daily café
                    </span>
                    <span class="text-ink">
                        5 kursi &middot; Sen&ndash;Jum {{ $weekdayHoursText }}, Sab&ndash;Min {{ $weekendHoursText }}
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-3 self-start lg:self-auto">
                <button
                    type="button"
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'create-session-modal')"
                    class="inline-flex items-center justify-center gap-1.5 whitespace-nowrap rounded-full bg-espresso px-5 py-2.5 text-sm font-medium text-ink-inverse hover:opacity-90 transition"
                >
                    <span>+ Tambah sesi</span>
                </button>

                <button
                    type="button"
                    x-data=""
                    x-on:click.prevent="$dispatch('open-modal', 'standard-cafe-hours-modal')"
                    class="inline-flex items-center gap-1 text-xs sm:text-sm font-semibold text-espresso hover:underline"
                >
                    <span>Ubah</span>
                    <span aria-hidden="true">&rsaquo;</span>
                </button>
            </div>
        </div>

        {{-- Grid 7 Kolom Hari (Senin – Minggu) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 xl:grid-cols-7 gap-3.5">
            @foreach ($weekDays as $dayDate)
                @php
                    $dateStr = $dayDate->toDateString();
                    $isoDay = $dayDate->dayOfWeekIso;
                    $isToday = $dateStr === $todayStr;
                    $isWeekend = in_array($isoDay, [6, 7], true);

                    $daySessions = $sessionsByDate->get($dateStr, collect())->sortBy('start_time')->values();
                    $sessionsByTime = $daySessions->keyBy(fn ($s) => substr((string) $s->start_time, 0, 5));

                    $totalDaySessions = $daySessions->count();
                    $openDaySessions = $daySessions->filter(fn ($s) => ! $s->is_closed)->count();
                    $totalBookedDay = (int) $daySessions->sum(fn ($s) => (int) ($s->active_reservations_count ?? 0));
                    $closedWithBookings = (int) $daySessions
                        ->filter(fn ($s) => (bool) $s->is_closed && (int) ($s->active_reservations_count ?? 0) > 0)
                        ->sum(fn ($s) => (int) ($s->active_reservations_count ?? 0));

                    $override = $overridesByDate->get($dateStr);
                    $standardHour = $cafeHoursByDay->get($isoDay);

                    $cafeBadgeText = 'Jam standar';
                    $cafeBadgeStyle = 'bg-sunken text-ink-secondary';
                    $cafeTimeDisplay = $isWeekend ? '17:00 – 20:00' : '08:00 – 19:00';
                    $isCafeClosed = false;

                    if ($override) {
                        if ($override->is_closed) {
                            $isCafeClosed = true;
                            $cafeBadgeText = 'Libur';
                            $cafeBadgeStyle = 'bg-red-100 text-red-800';
                            $cafeTimeDisplay = 'Tutup';
                        } else {
                            $cafeBadgeText = $override->preset ? 'Diubah · ' . $override->preset : 'Diubah';
                            $cafeBadgeStyle = 'bg-espresso text-ink-inverse';
                            $cafeTimeDisplay = substr((string) $override->open_time, 0, 5) . ' – ' . substr((string) $override->close_time, 0, 5);
                        }
                    } elseif ($standardHour) {
                        if ($standardHour->is_closed) {
                            $isCafeClosed = true;
                            $cafeBadgeText = 'Libur';
                            $cafeBadgeStyle = 'bg-red-100 text-red-800';
                            $cafeTimeDisplay = 'Tutup';
                        } else {
                            $cafeTimeDisplay = substr((string) $standardHour->open_time, 0, 5) . ' – ' . substr((string) $standardHour->close_time, 0, 5);
                        }
                    }

                    $cardHighlightClass = $isToday
                        ? 'border-espresso ring-2 ring-espresso/20 bg-surface'
                        : ($isWeekend
                            ? 'border-amber-300/80 bg-surface'
                            : 'border-line bg-surface');
                @endphp

                <article class="rounded-[20px] border {{ $cardHighlightClass }} p-4 flex flex-col justify-between gap-4 transition hover:border-espresso/60">
                    <div class="space-y-4">
                        {{-- Header Tanggal Angka Besar + Nama Hari Singkat --}}
                        <div class="flex items-baseline justify-between gap-2 pb-3 border-b border-line">
                            <div class="flex items-baseline gap-2">
                                <span class="font-display text-2xl font-bold leading-none text-ink">
                                    {{ $dayDate->format('d') }}
                                </span>
                                <span class="text-sm font-medium text-ink-secondary">
                                    {{ $shortDayNames[$isoDay] }}
                                </span>
                            </div>

                            @if ($isToday)
                                <span class="rounded-full bg-espresso px-2 py-0.5 text-[10px] font-medium text-ink-inverse">
                                    Hari ini
                                </span>
                            @elseif ($isWeekend)
                                <span class="rounded-full bg-amber-100/80 px-2 py-0.5 text-[10px] font-medium text-amber-900">
                                    Akhir pekan
                                </span>
                            @endif
                        </div>

                        {{-- Blok Omakase --}}
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-ink-secondary">
                                    Omakase
                                </span>
                                @if ($totalDaySessions > 0)
                                    <span class="text-[11px] font-medium text-espresso">
                                        {{ $openDaySessions }} dari {{ $totalDaySessions }} sesi
                                    </span>
                                @endif
                            </div>

                            @if ($totalDaySessions === 0)
                                <p class="text-xs text-ink-secondary py-1">
                                    Tidak ada
                                </p>
                            @else
                                {{-- Daftar Slot Jam Ringkas --}}
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($daySessions as $sessionItem)
                                        @php
                                            $slotStr = substr((string) $sessionItem->start_time, 0, 5);
                                            $bookedCount = (int) ($sessionItem->active_reservations_count ?? 0);
                                            $capCount = (int) ($sessionItem->capacity ?? 3);
                                            $isFull = ! $sessionItem->is_closed && $bookedCount >= $capCount;
                                        @endphp
                                        <button
                                            type="button"
                                            x-data=""
                                            x-on:click.prevent="$dispatch('open-modal', 'edit-session-{{ $sessionItem->id }}')"
                                            title="{{ $sessionItem->shared_topic }} · Brewer: {{ $sessionItem->brewer_name }} ({{ $bookedCount }}/{{ $capCount }} kursi)"
                                            class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-medium border transition {{ $sessionItem->is_closed
                                                ? 'border-red-200 bg-red-50 text-red-700 line-through'
                                                : ($isFull
                                                    ? 'border-amber-200 bg-amber-50 text-amber-900 line-through'
                                                    : 'border-line bg-page text-ink hover:border-espresso') }}"
                                        >
                                            <span>{{ $slotStr }}</span>
                                        </button>
                                    @endforeach
                                </div>

                                {{-- Ringkasan Reservasi / Peringatan Tutup --}}
                                <p class="text-[11px] text-ink-secondary">
                                    {{ $totalBookedDay }} reservasi aktif
                                </p>

                                @if ($closedWithBookings > 0)
                                    <div class="rounded-xl border border-red-200 bg-red-50 px-2.5 py-1.5 text-[11px] text-red-800 leading-snug">
                                        {{ $closedWithBookings }} tamu perlu dihubungi (sesi ditutup).
                                    </div>
                                @endif
                            @endif
                        </div>

                        {{-- Blok Daily Café --}}
                        <div class="pt-3 border-t border-line space-y-1.5">
                            <div class="flex items-center justify-between gap-1">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-ink-secondary">
                                    Daily café
                                </span>
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-medium {{ $cafeBadgeStyle }}">
                                    {{ $cafeBadgeText }}
                                </span>
                            </div>

                            <p class="text-xs font-semibold {{ $isCafeClosed ? 'text-red-700' : 'text-ink' }}">
                                {{ $cafeTimeDisplay }}
                            </p>
                        </div>
                    </div>

                    {{-- Footer Kartu: Tautan Atur > --}}
                    <div class="pt-2 border-t border-line/70 flex items-center justify-between">
                        <button
                            type="button"
                            x-data=""
                            x-on:click.prevent="$dispatch('open-modal', 'manage-day-{{ $dateStr }}')"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-espresso hover:underline"
                        >
                            <span>Atur</span>
                            <span aria-hidden="true">&rsaquo;</span>
                        </button>

                        @if ($totalDaySessions > 0)
                            <span class="text-[11px] text-ink-secondary truncate max-w-[110px]" title="{{ $daySessions->first()->brewer_name }}">
                                {{ $daySessions->first()->brewer_name }}
                            </span>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        {{-- Footer Catatan di Bawah Kartu Utama --}}
        <div class="pt-4 border-t border-line flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-ink-secondary">
            <p>
                Reservasi yang sudah masuk tetap tersimpan saat hari ditutup. Anda diminta menghubungi tamu lebih dulu.
            </p>
            <p class="font-medium text-ink shrink-0">
                Perubahan tersimpan otomatis
            </p>
        </div>
    </div>

    {{-- ===================================================================== --}}
    {{-- MODAL KELOLA PER HARI (SESI OMAKASE HARI INI + JAM DAILY CAFÉ)        --}}
    {{-- ===================================================================== --}}
    @foreach ($weekDays as $dayDate)
        @php
            $dateStr = $dayDate->toDateString();
            $isoDay = $dayDate->dayOfWeekIso;
            $isWeekend = in_array($isoDay, [6, 7], true);
            $daySessions = $sessionsByDate->get($dateStr, collect())->sortBy('start_time')->values();
            $override = $overridesByDate->get($dateStr);
            $standardHour = $cafeHoursByDay->get($isoDay);
            $isDayModalOpen = old('_form_type') === 'day_override_' . $dateStr
                || old('_form_type') === 'quick_store_session_' . $dateStr;
        @endphp

        <x-modal name="manage-day-{{ $dateStr }}" :show="$isDayModalOpen" focusable>
            <div class="p-6 text-left space-y-6 bg-surface max-h-[85vh] overflow-y-auto">
                <div class="flex items-start justify-between gap-3 border-b border-line pb-3">
                    <div>
                        <h3 class="font-display text-lg font-semibold text-ink">
                            Atur jadwal &middot; {{ $dayDate->locale('id')->translatedFormat('l, d F Y') }}
                        </h3>
                        <p class="text-xs text-ink-secondary mt-0.5">
                            Kelola sesi Omakase dan jam operasional Daily café khusus untuk tanggal ini.
                        </p>
                    </div>
                    <button
                        type="button"
                        x-on:click="$dispatch('close')"
                        class="rounded-full p-1 text-ink-secondary hover:bg-sunken hover:text-ink"
                    >
                        &times;
                    </button>
                </div>

                {{-- Bagian A: Daftar Sesi Omakase pada Tanggal Ini --}}
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-ink-secondary">
                            Sesi Omakase pada tanggal ini
                        </h4>
                    </div>

                    @if ($daySessions->isNotEmpty())
                        <div class="space-y-2">
                            @foreach ($daySessions as $dSession)
                                @php
                                    $dSlot = substr((string) $dSession->start_time, 0, 5);
                                    $dBooked = (int) ($dSession->active_reservations_count ?? 0);
                                    $dCap = (int) ($dSession->capacity ?? 3);
                                @endphp
                                <div class="rounded-2xl border border-line bg-page p-3.5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                    <div class="space-y-0.5">
                                        <div class="flex items-center gap-2">
                                            <span class="font-semibold text-sm text-ink">{{ $dSlot }} WIB</span>
                                            @if ($dSession->is_closed)
                                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-medium text-red-800">
                                                    Ditutup
                                                </span>
                                            @else
                                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-medium text-emerald-800">
                                                    Buka ({{ $dBooked }}/{{ $dCap }} kursi)
                                                </span>
                                            @endif
                                        </div>
                                        <p class="text-xs font-medium text-ink">{{ $dSession->shared_topic }}</p>
                                        <p class="text-xs text-ink-secondary">Brewer: {{ $dSession->brewer_name }}</p>
                                        @if ($dSession->is_closed && $dSession->closed_reason)
                                            <p class="text-xs text-red-700">Alasan: {{ $dSession->closed_reason }}</p>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <button
                                            type="button"
                                            x-on:click="$dispatch('close'); $dispatch('open-modal', 'edit-session-{{ $dSession->id }}')"
                                            class="rounded-full border border-line bg-surface px-3 py-1.5 text-xs font-medium text-ink hover:bg-sunken transition"
                                        >
                                            Ubah / Tutup
                                        </button>

                                        <form
                                            method="POST"
                                            action="{{ route('admin.schedule.destroy', $dSession) }}"
                                            onsubmit="return confirm('{{ $dBooked > 0 ? 'Sesi ini memiliki ' . $dBooked . ' reservasi aktif dan tidak dapat dihapus. Lanjutkan?' : 'Yakin ingin menghapus sesi pukul ' . $dSlot . ' ini?' }}')"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="rounded-full border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-100 transition"
                                            >
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <p class="rounded-2xl border border-dashed border-line bg-page px-4 py-3 text-xs text-ink-secondary">
                            Belum ada sesi Omakase pada tanggal ini.
                        </p>
                    @endif

                    {{-- Form Cepat Tambah Sesi pada Tanggal Ini --}}
                    @if ($dayDate->greaterThanOrEqualTo($today))
                        <form
                            method="POST"
                            action="{{ route('admin.schedule.store') }}"
                            class="rounded-2xl border border-line bg-page p-4 space-y-3"
                        >
                            @csrf
                            <input type="hidden" name="_form_type" value="quick_store_session_{{ $dateStr }}">
                            <input type="hidden" name="date" value="{{ $dateStr }}">

                            <p class="text-xs font-semibold text-ink">
                                + Tambah sesi Omakase di tanggal ini
                            </p>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <x-input-label for="q_time_{{ $dateStr }}" value="Jam mulai" />
                                    <select
                                        id="q_time_{{ $dateStr }}"
                                        name="start_time"
                                        required
                                        class="mt-1 block w-full rounded-xl border-line bg-surface text-xs text-ink focus:border-espresso focus:ring-espresso"
                                    >
                                        <option value="">-- Pilih slot --</option>
                                        @foreach ($standardBatches as $batch)
                                            <option
                                                value="{{ $batch }}"
                                                @selected(old('_form_type') === 'quick_store_session_' . $dateStr && old('start_time') === $batch)
                                            >
                                                {{ $batch }} WIB
                                            </option>
                                        @endforeach
                                    </select>
                                    @if (old('_form_type') === 'quick_store_session_' . $dateStr)
                                        <x-input-error :messages="$errors->get('start_time')" class="mt-1" />
                                    @endif
                                </div>

                                <div>
                                    <x-input-label for="q_brewer_{{ $dateStr }}" value="Nama brewer" />
                                    <x-text-input
                                        id="q_brewer_{{ $dateStr }}"
                                        name="brewer_name"
                                        type="text"
                                        maxlength="100"
                                        placeholder="Nama brewer"
                                        class="mt-1 block w-full rounded-xl border-line bg-surface text-xs"
                                        :value="old('_form_type') === 'quick_store_session_' . $dateStr ? old('brewer_name') : ''"
                                        required
                                    />
                                    @if (old('_form_type') === 'quick_store_session_' . $dateStr)
                                        <x-input-error :messages="$errors->get('brewer_name')" class="mt-1" />
                                    @endif
                                </div>

                                <div>
                                    <x-input-label for="q_topic_{{ $dateStr }}" value="Topik sesi" />
                                    <x-text-input
                                        id="q_topic_{{ $dateStr }}"
                                        name="shared_topic"
                                        type="text"
                                        maxlength="100"
                                        placeholder="Topik seduh"
                                        class="mt-1 block w-full rounded-xl border-line bg-surface text-xs"
                                        :value="old('_form_type') === 'quick_store_session_' . $dateStr ? old('shared_topic') : ''"
                                        required
                                    />
                                    @if (old('_form_type') === 'quick_store_session_' . $dateStr)
                                        <x-input-error :messages="$errors->get('shared_topic')" class="mt-1" />
                                    @endif
                                </div>
                            </div>

                            <div class="flex justify-end">
                                <button
                                    type="submit"
                                    class="rounded-full bg-espresso px-4 py-1.5 text-xs font-medium text-ink-inverse hover:opacity-90 transition"
                                >
                                    Simpan sesi
                                </button>
                            </div>
                        </form>
                    @endif
                </div>

                {{-- Bagian B: Pengaturan Jam Operasional Daily Café untuk Tanggal Ini --}}
                <form
                    method="POST"
                    action="{{ route('admin.schedule.cafe-hours.save') }}"
                    class="pt-4 border-t border-line space-y-4"
                >
                    @csrf
                    <input type="hidden" name="_form_type" value="day_override_{{ $dateStr }}">
                    <input type="hidden" name="date" value="{{ $dateStr }}">

                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-ink-secondary">
                            Jam operasional Daily café (override tanggal)
                        </h4>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <x-input-label for="d_preset_{{ $dateStr }}" value="Preset" />
                            <select
                                id="d_preset_{{ $dateStr }}"
                                name="preset"
                                class="mt-1 block w-full rounded-xl border-line bg-page text-xs text-ink focus:border-espresso focus:ring-espresso"
                            >
                                <option value="">-- Preset --</option>
                                @foreach (['Standar', 'Siang', 'Malam', 'Seharian', 'Tutup'] as $pItem)
                                    <option
                                        value="{{ $pItem }}"
                                        @selected((old('_form_type') === 'day_override_' . $dateStr ? old('preset') : ($override?->preset ?? '')) === $pItem)
                                    >
                                        {{ $pItem }}
                                    </option>
                                @endforeach
                            </select>
                            @if (old('_form_type') === 'day_override_' . $dateStr)
                                <x-input-error :messages="$errors->get('preset')" class="mt-1" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="d_open_{{ $dateStr }}" value="Jam buka" />
                            <x-text-input
                                id="d_open_{{ $dateStr }}"
                                name="open_time"
                                type="time"
                                class="mt-1 block w-full rounded-xl border-line bg-page text-xs"
                                :value="old('_form_type') === 'day_override_' . $dateStr ? old('open_time') : ($override && $override->open_time ? substr((string) $override->open_time, 0, 5) : ($standardHour && $standardHour->open_time ? substr((string) $standardHour->open_time, 0, 5) : ($isWeekend ? '17:00' : '08:00')))"
                            />
                            @if (old('_form_type') === 'day_override_' . $dateStr)
                                <x-input-error :messages="$errors->get('open_time')" class="mt-1" />
                            @endif
                        </div>

                        <div>
                            <x-input-label for="d_close_{{ $dateStr }}" value="Jam tutup" />
                            <x-text-input
                                id="d_close_{{ $dateStr }}"
                                name="close_time"
                                type="time"
                                class="mt-1 block w-full rounded-xl border-line bg-page text-xs"
                                :value="old('_form_type') === 'day_override_' . $dateStr ? old('close_time') : ($override && $override->close_time ? substr((string) $override->close_time, 0, 5) : ($standardHour && $standardHour->close_time ? substr((string) $standardHour->close_time, 0, 5) : ($isWeekend ? '20:00' : '19:00')))"
                            />
                            @if (old('_form_type') === 'day_override_' . $dateStr)
                                <x-input-error :messages="$errors->get('close_time')" class="mt-1" />
                            @endif
                        </div>
                    </div>

                    <label for="d_closed_{{ $dateStr }}" class="inline-flex items-center gap-2 text-xs sm:text-sm text-ink cursor-pointer">
                        <input
                            id="d_closed_{{ $dateStr }}"
                            name="is_closed"
                            type="checkbox"
                            value="1"
                            @checked(old('_form_type') === 'day_override_' . $dateStr ? (bool) old('is_closed') : (bool) ($override?->is_closed ?? false))
                            class="rounded border-line text-espresso focus:ring-espresso"
                        >
                        <span>Tutup Daily café seharian pada tanggal ini</span>
                    </label>

                    <div class="flex justify-end gap-2.5 pt-3 border-t border-line">
                        <button
                            type="button"
                            x-on:click="$dispatch('close')"
                            class="rounded-full border border-line bg-page px-4 py-2 text-xs font-medium text-ink hover:bg-sunken transition"
                        >
                            Tutup
                        </button>
                        <button
                            type="submit"
                            class="rounded-full bg-espresso px-5 py-2 text-xs font-medium text-ink-inverse hover:opacity-90 transition"
                        >
                            Simpan jam café
                        </button>
                    </div>
                </form>
            </div>
        </x-modal>
    @endforeach

    {{-- ===================================================================== --}}
    {{-- MODAL EDIT PER SESI OMAKASE                                           --}}
    {{-- ===================================================================== --}}
    @foreach ($sessions as $session)
        @php
            $sDate = \Illuminate\Support\Carbon::parse($session->date)->format('Y-m-d');
            $sTime = substr((string) $session->start_time, 0, 5);
            $sActiveCount = (int) ($session->active_reservations_count ?? 0);
            $isEditingModal = old('_form_type') === 'update_session_' . $session->id;
        @endphp

        <x-modal name="edit-session-{{ $session->id }}" :show="$isEditingModal" focusable>
            <form
                method="POST"
                action="{{ route('admin.schedule.update', $session) }}"
                class="p-6 text-left space-y-4 bg-surface"
            >
                @csrf
                @method('PUT')
                <input type="hidden" name="_form_type" value="update_session_{{ $session->id }}">

                <div class="border-b border-line pb-3">
                    <h3 class="font-display text-lg font-semibold text-ink">
                        Ubah sesi Omakase
                    </h3>
                    <p class="text-xs text-ink-secondary mt-0.5">
                        Perbarui jadwal, brewer, topik, atau status buka/tutup sesi.
                    </p>
                </div>

                @if ($sActiveCount > 0)
                    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900">
                        Sesi ini sudah memiliki <strong>{{ $sActiveCount }} reservasi aktif</strong>. Jika ditutup, reservasi lama tetap tersimpan dan tamu perlu dihubungi lebih dulu.
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="edit_date_{{ $session->id }}" value="Tanggal sesi" />
                        <x-text-input
                            id="edit_date_{{ $session->id }}"
                            name="date"
                            type="date"
                            class="mt-1 block w-full rounded-xl border-line bg-page"
                            :value="$isEditingModal ? old('date') : $sDate"
                            required
                        />
                        @if ($isEditingModal)
                            <x-input-error :messages="$errors->get('date')" class="mt-1" />
                        @endif
                    </div>

                    <div>
                        <x-input-label for="edit_start_time_{{ $session->id }}" value="Jam mulai" />
                        <select
                            id="edit_start_time_{{ $session->id }}"
                            name="start_time"
                            required
                            class="mt-1 block w-full rounded-xl border-line bg-page text-sm text-ink focus:border-espresso focus:ring-espresso"
                        >
                            @foreach ($standardBatches as $slot)
                                <option
                                    value="{{ $slot }}"
                                    @selected(($isEditingModal ? old('start_time') : $sTime) === $slot)
                                >
                                    {{ $slot }} WIB
                                </option>
                            @endforeach
                        </select>
                        @if ($isEditingModal)
                            <x-input-error :messages="$errors->get('start_time')" class="mt-1" />
                        @endif
                    </div>

                    <div>
                        <x-input-label for="edit_brewer_name_{{ $session->id }}" value="Nama brewer" />
                        <x-text-input
                            id="edit_brewer_name_{{ $session->id }}"
                            name="brewer_name"
                            type="text"
                            maxlength="100"
                            class="mt-1 block w-full rounded-xl border-line bg-page"
                            :value="$isEditingModal ? old('brewer_name') : $session->brewer_name"
                            required
                        />
                        @if ($isEditingModal)
                            <x-input-error :messages="$errors->get('brewer_name')" class="mt-1" />
                        @endif
                    </div>

                    <div>
                        <x-input-label for="edit_shared_topic_{{ $session->id }}" value="Topik sesi" />
                        <x-text-input
                            id="edit_shared_topic_{{ $session->id }}"
                            name="shared_topic"
                            type="text"
                            maxlength="100"
                            class="mt-1 block w-full rounded-xl border-line bg-page"
                            :value="$isEditingModal ? old('shared_topic') : $session->shared_topic"
                            required
                        />
                        @if ($isEditingModal)
                            <x-input-error :messages="$errors->get('shared_topic')" class="mt-1" />
                        @endif
                    </div>

                    <div>
                        <x-input-label for="edit_duration_{{ $session->id }}" value="Durasi (menit)" />
                        <x-text-input
                            id="edit_duration_{{ $session->id }}"
                            name="duration_minutes"
                            type="number"
                            min="1"
                            class="mt-1 block w-full rounded-xl border-line bg-page"
                            :value="$isEditingModal ? old('duration_minutes') : ($session->duration_minutes ?? 75)"
                        />
                        @if ($isEditingModal)
                            <x-input-error :messages="$errors->get('duration_minutes')" class="mt-1" />
                        @endif
                    </div>

                    <div>
                        <x-input-label for="edit_capacity_{{ $session->id }}" value="Kapasitas kursi" />
                        <x-text-input
                            id="edit_capacity_{{ $session->id }}"
                            name="capacity"
                            type="number"
                            min="1"
                            class="mt-1 block w-full rounded-xl border-line bg-page"
                            :value="$isEditingModal ? old('capacity') : ($session->capacity ?? 3)"
                        />
                        @if ($isEditingModal)
                            <x-input-error :messages="$errors->get('capacity')" class="mt-1" />
                        @endif
                    </div>
                </div>

                <div class="space-y-3 pt-1">
                    <label for="edit_is_closed_{{ $session->id }}" class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                        <input
                            id="edit_is_closed_{{ $session->id }}"
                            name="is_closed"
                            type="checkbox"
                            value="1"
                            @checked($isEditingModal ? (bool) old('is_closed') : (bool) $session->is_closed)
                            class="rounded border-line text-espresso focus:ring-espresso"
                        >
                        <span>Tutup sesi ini (tidak menerima reservasi baru)</span>
                    </label>

                    <div>
                        <x-input-label for="edit_closed_reason_{{ $session->id }}" value="Alasan penutupan (opsional)" />
                        <x-text-input
                            id="edit_closed_reason_{{ $session->id }}"
                            name="closed_reason"
                            type="text"
                            maxlength="255"
                            placeholder="Contoh: Acara privat / kalibrasi bar"
                            class="mt-1 block w-full rounded-xl border-line bg-page"
                            :value="$isEditingModal ? old('closed_reason') : $session->closed_reason"
                        />
                        @if ($isEditingModal)
                            <x-input-error :messages="$errors->get('closed_reason')" class="mt-1" />
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2.5 pt-4 border-t border-line">
                    <button
                        type="submit"
                        form="delete-session-form-{{ $session->id }}"
                        class="rounded-full border border-red-200 bg-red-50 px-4 py-2 text-xs font-medium text-red-700 hover:bg-red-100 transition"
                    >
                        Hapus sesi
                    </button>

                    <div class="flex items-center gap-2.5">
                        <button
                            type="button"
                            x-on:click="$dispatch('close')"
                            class="rounded-full border border-line bg-page px-4 py-2 text-xs sm:text-sm font-medium text-ink hover:bg-sunken transition"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="rounded-full bg-espresso px-5 py-2 text-xs sm:text-sm font-medium text-ink-inverse hover:opacity-90 transition"
                        >
                            Simpan perubahan
                        </button>
                    </div>
                </div>
            </form>

            <form
                id="delete-session-form-{{ $session->id }}"
                method="POST"
                action="{{ route('admin.schedule.destroy', $session) }}"
                onsubmit="return confirm('{{ $sActiveCount > 0 ? 'Sesi ini memiliki ' . $sActiveCount . ' reservasi aktif dan tidak dapat dihapus. Lanjutkan?' : 'Yakin ingin menghapus sesi Omakase ini?' }}')"
                class="hidden"
            >
                @csrf
                @method('DELETE')
            </form>
        </x-modal>
    @endforeach

    {{-- ===================================================================== --}}
    {{-- MODAL TAMBAH SESI OMAKASE BARU                                        --}}
    {{-- ===================================================================== --}}
    <x-modal name="create-session-modal" :show="old('_form_type') === 'store_session'" focusable>
        <form
            method="POST"
            action="{{ route('admin.schedule.store') }}"
            class="p-6 text-left space-y-4 bg-surface"
        >
            @csrf
            <input type="hidden" name="_form_type" value="store_session">

            <div class="border-b border-line pb-3">
                <h3 class="font-display text-lg font-semibold text-ink">
                    Tambah sesi Omakase baru
                </h3>
                <p class="text-xs text-ink-secondary mt-0.5">
                    Pilih tanggal (tidak di masa lalu) dan salah satu slot batch (10:00, 12:30, atau 15:00).
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-input-label for="store_date" value="Tanggal sesi" />
                    <x-text-input
                        id="store_date"
                        name="date"
                        type="date"
                        class="mt-1 block w-full rounded-xl border-line bg-page"
                        :value="old('_form_type') === 'store_session' ? old('date') : ''"
                        required
                    />
                    @if (old('_form_type') === 'store_session')
                        <x-input-error :messages="$errors->get('date')" class="mt-1" />
                    @endif
                </div>

                <div>
                    <x-input-label for="store_start_time" value="Jam mulai (batch)" />
                    <select
                        id="store_start_time"
                        name="start_time"
                        required
                        class="mt-1 block w-full rounded-xl border-line bg-page text-sm text-ink focus:border-espresso focus:ring-espresso"
                    >
                        <option value="">-- Pilih jam mulai --</option>
                        @foreach ($standardBatches as $batchSlot)
                            <option
                                value="{{ $batchSlot }}"
                                @selected(old('_form_type') === 'store_session' && old('start_time') === $batchSlot)
                            >
                                {{ $batchSlot }} WIB
                            </option>
                        @endforeach
                    </select>
                    @if (old('_form_type') === 'store_session')
                        <x-input-error :messages="$errors->get('start_time')" class="mt-1" />
                    @endif
                </div>

                <div>
                    <x-input-label for="store_brewer_name" value="Nama brewer" />
                    <x-text-input
                        id="store_brewer_name"
                        name="brewer_name"
                        type="text"
                        maxlength="100"
                        placeholder="Contoh: Raka Pratama"
                        class="mt-1 block w-full rounded-xl border-line bg-page"
                        :value="old('_form_type') === 'store_session' ? old('brewer_name') : ''"
                        required
                    />
                    @if (old('_form_type') === 'store_session')
                        <x-input-error :messages="$errors->get('brewer_name')" class="mt-1" />
                    @endif
                </div>

                <div>
                    <x-input-label for="store_shared_topic" value="Topik sesi" />
                    <x-text-input
                        id="store_shared_topic"
                        name="shared_topic"
                        type="text"
                        maxlength="100"
                        placeholder="Contoh: Eksplorasi Washed Ethiopia"
                        class="mt-1 block w-full rounded-xl border-line bg-page"
                        :value="old('_form_type') === 'store_session' ? old('shared_topic') : ''"
                        required
                    />
                    @if (old('_form_type') === 'store_session')
                        <x-input-error :messages="$errors->get('shared_topic')" class="mt-1" />
                    @endif
                </div>

                <div>
                    <x-input-label for="store_duration_minutes" value="Durasi (menit)" />
                    <x-text-input
                        id="store_duration_minutes"
                        name="duration_minutes"
                        type="number"
                        min="1"
                        class="mt-1 block w-full rounded-xl border-line bg-page"
                        :value="old('_form_type') === 'store_session' ? old('duration_minutes', 75) : 75"
                    />
                    @if (old('_form_type') === 'store_session')
                        <x-input-error :messages="$errors->get('duration_minutes')" class="mt-1" />
                    @endif
                </div>

                <div>
                    <x-input-label for="store_capacity" value="Kapasitas kursi (bar)" />
                    <x-text-input
                        id="store_capacity"
                        name="capacity"
                        type="number"
                        min="1"
                        class="mt-1 block w-full rounded-xl border-line bg-page"
                        :value="old('_form_type') === 'store_session' ? old('capacity', 3) : 3"
                    />
                    @if (old('_form_type') === 'store_session')
                        <x-input-error :messages="$errors->get('capacity')" class="mt-1" />
                    @endif
                </div>
            </div>

            <div class="space-y-3 pt-1">
                <label for="store_is_closed" class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                    <input
                        id="store_is_closed"
                        name="is_closed"
                        type="checkbox"
                        value="1"
                        @checked(old('_form_type') === 'store_session' && old('is_closed'))
                        class="rounded border-line text-espresso focus:ring-espresso"
                    >
                    <span>Tandai sesi ditutup sementara</span>
                </label>

                <div>
                    <x-input-label for="store_closed_reason" value="Alasan penutupan (opsional)" />
                    <x-text-input
                        id="store_closed_reason"
                        name="closed_reason"
                        type="text"
                        maxlength="255"
                        placeholder="Diisi bila sesi ditandai tutup"
                        class="mt-1 block w-full rounded-xl border-line bg-page"
                        :value="old('_form_type') === 'store_session' ? old('closed_reason') : ''"
                    />
                    @if (old('_form_type') === 'store_session')
                        <x-input-error :messages="$errors->get('closed_reason')" class="mt-1" />
                    @endif
                </div>
            </div>

            <div class="flex justify-end gap-2.5 pt-4 border-t border-line">
                <button
                    type="button"
                    x-on:click="$dispatch('close')"
                    class="rounded-full border border-line bg-page px-4 py-2 text-xs sm:text-sm font-medium text-ink hover:bg-sunken transition"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="rounded-full bg-espresso px-5 py-2 text-xs sm:text-sm font-medium text-ink-inverse hover:opacity-90 transition"
                >
                    Simpan sesi
                </button>
            </div>
        </form>
    </x-modal>

    {{-- ===================================================================== --}}
    {{-- MODAL PENGATURAN JAM STANDAR MINGGUAN CAFÉ                            --}}
    {{-- ===================================================================== --}}
    <x-modal name="standard-cafe-hours-modal" :show="old('_form_type') === 'standard_cafe_hour'" focusable>
        <div class="p-6 text-left space-y-5 bg-surface">
            <div class="border-b border-line pb-3">
                <h3 class="font-display text-lg font-semibold text-ink">
                    Ubah jam standar Daily café
                </h3>
                <p class="text-xs text-ink-secondary mt-0.5">
                    Pilih hari dalam sepekan (Senin&ndash;Minggu) untuk memperbarui jam buka dan tutup standar.
                </p>
            </div>

            <form method="POST" action="{{ route('admin.schedule.cafe-hours.save') }}" class="space-y-4">
                @csrf
                <input type="hidden" name="_form_type" value="standard_cafe_hour">

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <x-input-label for="std_day_of_week" value="Hari" />
                        <select
                            id="std_day_of_week"
                            name="day_of_week"
                            required
                            class="mt-1 block w-full rounded-xl border-line bg-page text-sm text-ink focus:border-espresso focus:ring-espresso"
                        >
                            <option value="">-- Pilih hari --</option>
                            @foreach ($fullDayNames as $dayNum => $dayText)
                                <option
                                    value="{{ $dayNum }}"
                                    @selected(old('_form_type') === 'standard_cafe_hour' && (int) old('day_of_week') === $dayNum)
                                >
                                    {{ $dayText }}
                                </option>
                            @endforeach
                        </select>
                        @if (old('_form_type') === 'standard_cafe_hour')
                            <x-input-error :messages="$errors->get('day_of_week')" class="mt-1" />
                        @endif
                    </div>

                    <div>
                        <x-input-label for="std_open_time" value="Jam buka" />
                        <x-text-input
                            id="std_open_time"
                            name="open_time"
                            type="time"
                            class="mt-1 block w-full rounded-xl border-line bg-page"
                            :value="old('_form_type') === 'standard_cafe_hour' ? old('open_time', '08:00') : '08:00'"
                        />
                        @if (old('_form_type') === 'standard_cafe_hour')
                            <x-input-error :messages="$errors->get('open_time')" class="mt-1" />
                        @endif
                    </div>

                    <div>
                        <x-input-label for="std_close_time" value="Jam tutup" />
                        <x-text-input
                            id="std_close_time"
                            name="close_time"
                            type="time"
                            class="mt-1 block w-full rounded-xl border-line bg-page"
                            :value="old('_form_type') === 'standard_cafe_hour' ? old('close_time', '19:00') : '19:00'"
                        />
                        @if (old('_form_type') === 'standard_cafe_hour')
                            <x-input-error :messages="$errors->get('close_time')" class="mt-1" />
                        @endif
                    </div>
                </div>

                <div>
                    <label for="std_is_closed" class="inline-flex items-center gap-2 text-sm text-ink cursor-pointer">
                        <input
                            id="std_is_closed"
                            name="is_closed"
                            type="checkbox"
                            value="1"
                            @checked(old('_form_type') === 'standard_cafe_hour' && old('is_closed'))
                            class="rounded border-line text-espresso focus:ring-espresso"
                        >
                        <span>Libur / tutup seharian setiap hari tersebut</span>
                    </label>
                </div>

                <div class="flex justify-end gap-2.5 pt-3 border-t border-line">
                    <button
                        type="button"
                        x-on:click="$dispatch('close')"
                        class="rounded-full border border-line bg-page px-4 py-2 text-xs sm:text-sm font-medium text-ink hover:bg-sunken transition"
                    >
                        Tutup
                    </button>
                    <button
                        type="submit"
                        class="rounded-full bg-espresso px-5 py-2 text-xs sm:text-sm font-medium text-ink-inverse hover:opacity-90 transition"
                    >
                        Simpan jam standar
                    </button>
                </div>
            </form>

            {{-- Ringkasan 7 Hari Saat Ini --}}
            <div class="rounded-2xl border border-line bg-page p-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-ink-secondary mb-2.5">
                    Jadwal standar aktif saat ini
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                    @foreach ($fullDayNames as $dNum => $dLabel)
                        @php $rowHour = $cafeHoursByDay->get($dNum); @endphp
                        <div class="flex items-center justify-between rounded-xl bg-surface px-3 py-2 border border-line">
                            <span class="font-medium text-ink">{{ $dLabel }}</span>
                            @if ($rowHour && $rowHour->is_closed)
                                <span class="text-red-700 font-medium">Tutup</span>
                            @elseif ($rowHour)
                                <span class="text-ink-secondary">
                                    {{ substr((string) $rowHour->open_time, 0, 5) }} &ndash; {{ substr((string) $rowHour->close_time, 0, 5) }}
                                </span>
                            @else
                                <span class="text-ink-secondary">
                                    {{ in_array($dNum, [6, 7], true) ? '17:00 – 20:00' : '08:00 – 19:00' }}
                                </span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </x-modal>

    {{-- ===================================================================== --}}
    {{-- MODAL KONFIRMASI TUTUP HARI INI                                       --}}
    {{-- ===================================================================== --}}
    <x-modal name="close-today-modal" :show="false" focusable>
        <form
            method="POST"
            action="{{ route('admin.schedule.cafe-hours.save') }}"
            class="p-6 text-left space-y-4 bg-surface"
        >
            @csrf
            <input type="hidden" name="date" value="{{ $todayStr }}">
            <input type="hidden" name="is_closed" value="1">
            <input type="hidden" name="preset" value="Tutup">

            <div class="border-b border-line pb-3">
                <h3 class="font-display text-lg font-semibold text-ink">
                    Tutup operasional hari ini?
                </h3>
                <p class="text-xs text-ink-secondary mt-0.5">
                    {{ $today->locale('id')->translatedFormat('l, d F Y') }}
                </p>
            </div>

            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-xs sm:text-sm text-amber-900 space-y-1.5">
                <p class="font-semibold">Konfirmasi sebelum menutup hari ini:</p>
                <p>
                    Tindakan ini akan menandai Daily café <strong>tutup seharian</strong> untuk hari ini.
                    @if ($todayActiveGuests > 0)
                        Saat ini tercatat ada <strong>{{ $todayActiveGuests }} reservasi aktif</strong> pada sesi Omakase hari ini — reservasi yang sudah masuk tetap tersimpan dan Anda diminta menghubungi tamu lebih dulu.
                    @else
                        Reservasi yang sudah masuk tetap tersimpan di sistem.
                    @endif
                </p>
            </div>

            <div class="flex justify-end gap-2.5 pt-3 border-t border-line">
                <button
                    type="button"
                    x-on:click="$dispatch('close')"
                    class="rounded-full border border-line bg-page px-4 py-2 text-xs sm:text-sm font-medium text-ink hover:bg-sunken transition"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    class="rounded-full bg-red-700 px-5 py-2 text-xs sm:text-sm font-medium text-white hover:bg-red-800 transition"
                >
                    Ya, tutup hari ini
                </button>
            </div>
        </form>
    </x-modal>

    {{-- ===================================================================== --}}
    {{-- MODAL KONFIRMASI BUKA SEMUA MINGGU INI                                --}}
    {{-- ===================================================================== --}}
    <x-modal name="open-week-modal" :show="false" focusable>
        <div class="p-6 text-left space-y-4 bg-surface">
            <div class="border-b border-line pb-3">
                <h3 class="font-display text-lg font-semibold text-ink">
                    Buka semua jadwal minggu ini?
                </h3>
                <p class="text-xs text-ink-secondary mt-0.5">
                    Periode {{ $weekStart->locale('id')->translatedFormat('d M') }} &ndash; {{ $weekEnd->locale('id')->translatedFormat('d M Y') }}
                </p>
            </div>

            <p class="text-xs sm:text-sm text-ink-secondary">
                Pastikan seluruh hari dan sesi pada minggu ini kembali mengikuti jam standar operasional. Anda dapat memilih hari tertentu di bawah untuk langsung memulihkannya ke <strong>Jam standar</strong>:
            </p>

            <div class="space-y-3">
            @foreach ($weekDays as $wDay)
                @php
                    $wDateStr = $wDay->toDateString();
                    $wIso = $wDay->dayOfWeekIso;
                    $wIsWeekend = in_array($wIso, [6, 7], true);
                    $wStandard = $cafeHoursByDay->get($wIso);
                    $wOpen = $wStandard && $wStandard->open_time
                        ? substr((string) $wStandard->open_time, 0, 5)
                        : ($wIsWeekend ? '17:00' : '08:00');
                    $wClose = $wStandard && $wStandard->close_time
                        ? substr((string) $wStandard->close_time, 0, 5)
                        : ($wIsWeekend ? '20:00' : '19:00');
                    $wOverride = $overridesByDate->get($wDateStr);
                @endphp
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 rounded-2xl border border-line bg-page px-5 py-3.5 text-sm">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold text-base text-ink">
                            {{ $fullDayNames[$wIso] }}, {{ $wDay->locale('id')->translatedFormat('d M') }}
                        </span>
                        <span class="text-sm text-ink-secondary">
                            ({{ $wOverride && $wOverride->is_closed ? 'Saat ini Libur' : ($wOverride ? 'Diubah' : 'Jam standar') }})
                        </span>
                    </div>

                    <form method="POST" action="{{ route('admin.schedule.cafe-hours.save') }}" class="shrink-0">
                        @csrf
                        <input type="hidden" name="date" value="{{ $wDateStr }}">
                        <input type="hidden" name="open_time" value="{{ $wOpen }}">
                        <input type="hidden" name="close_time" value="{{ $wClose }}">
                        <input type="hidden" name="preset" value="Standar">
                        <button
                            type="submit"
                            class="inline-flex items-center justify-center whitespace-nowrap rounded-full border border-line bg-surface px-4 py-2 text-xs sm:text-sm font-medium text-espresso hover:bg-sunken transition"
                        >
                            Pulihkan ({{ $wOpen }}&ndash;{{ $wClose }})
                        </button>
                    </form>
                </div>
            @endforeach
        </div>

            <div class="flex justify-end pt-3 border-t border-line">
                <button
                    type="button"
                    x-on:click="$dispatch('close')"
                    class="rounded-full border border-line bg-page px-4 py-2 text-xs sm:text-sm font-medium text-ink hover:bg-sunken transition"
                >
                    Selesai
                </button>
            </div>
        </div>
    </x-modal>
</x-admin-layout>