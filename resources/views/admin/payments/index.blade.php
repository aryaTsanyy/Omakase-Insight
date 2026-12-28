{{--
    Invoice & follow up admin (Figma: "Admin / Invoice dan Follow Up" 121:3413, nomor WA tidak valid 157:5781).
    Variabel: $invoices, $selected (invoice di panel kanan atau null), $totalRemaining, $notContacted.
--}}
@use('App\Models\Guest')
@php
    $rupiah = fn (int $amount): string => 'Rp '.number_format($amount, 0, ',', '.');
    $session = fn ($invoice, string $format): string => $invoice->date->locale('id')->translatedFormat($format).' '.substr($invoice->start_time, 0, 5);
@endphp

<x-admin-layout group="operasional" page="Invoice" title="Invoice & follow up">
    <dl class="flex flex-wrap gap-2">
        @foreach (['Belum lunas' => $invoices->count().' invoice', 'Total sisa' => $rupiah($totalRemaining), 'Perlu follow up' => $notContacted] as $label => $value)
            <div class="flex items-center gap-2 rounded-2xl border border-line bg-surface px-[14px] py-[7px] text-label">
                <dt class="text-ink-secondary">{{ $label }}</dt>
                <dd class="font-medium text-ink">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    @error('invoice')
        <p class="mt-3 rounded-xl border border-danger/40 bg-danger/10 px-4 py-2 text-sm text-danger" role="alert">{{ $message }}</p>
    @enderror

    <div class="mt-4 grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_432px]">
        {{-- Panel / Invoice belum lunas --}}
        <section class="flex min-w-0 flex-col gap-3 rounded-[20px] border border-line bg-surface/95 p-5 shadow-glass">
            <div>
                <h1 class="font-display text-title font-medium text-ink">Invoice belum lunas</h1>
                <p class="mt-1 text-sm text-ink-secondary">Sisa 50% yang belum dibayar. Hubungi tamu lewat WhatsApp sebelum sesi dimulai.</p>
            </div>

            @if ($invoices->isEmpty())
                <div class="flex flex-col items-center justify-center gap-2 rounded-[14px] bg-sunken/60 px-6 py-16 text-center">
                    <p class="font-display text-title font-medium text-ink">Semua invoice lunas</p>
                    <p class="max-w-[420px] text-sm text-ink-secondary">Reservasi Omakase yang baru membayar DP akan muncul di sini.</p>
                </div>
            @else
                <div class="-mx-1 overflow-x-auto px-1">
                    <table class="w-full min-w-[660px] table-fixed border-separate border-spacing-y-3 text-left">
                        <thead>
                            <tr class="text-caption text-ink-secondary">
                                <th scope="col" class="w-[22%] px-3 font-normal">Tamu</th>
                                <th scope="col" class="w-[20%] px-3 font-normal">Sesi</th>
                                <th scope="col" class="w-[15%] px-3 font-normal">Sisa</th>
                                <th scope="col" class="px-3 font-normal" colspan="2">Follow up</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($invoices as $invoice)
                                @php
                                    $isSelected = $selected?->is($invoice);
                                    $last = $invoice->followUps->first();
                                    $cell = 'h-[58px] border-y px-3 text-sm first:rounded-l-xl first:border-l last:rounded-r-xl last:border-r '.($isSelected ? 'border-espresso' : 'border-line');
                                @endphp
                                <tr @class(['bg-sunken' => $isSelected])>
                                    <td class="{{ $cell }} truncate text-ink">{{ $invoice->guest?->name }}</td>
                                    <td class="{{ $cell }} text-ink">{{ $session($invoice, 'D j ·') }}</td>
                                    <td class="{{ $cell }} text-ink">{{ $rupiah($invoice->remainingAmount()) }}</td>
                                    <td class="{{ $cell }} whitespace-nowrap {{ $last ? 'text-ink' : 'text-danger' }}">{{ $last ? 'Dihubungi '.$last->contacted_at->locale('id')->translatedFormat('j M') : 'Belum dihubungi' }}</td>
                                    <td class="{{ $cell }} w-[136px] text-right">
                                        @if ($isSelected)
                                            <span class="inline-block whitespace-nowrap rounded-xl bg-espresso px-3 py-2 text-label font-medium text-ink-inverse" aria-current="true">Sedang dibuka</span>
                                        @else
                                            <a href="{{ route('admin.payments.show', $invoice->code) }}" class="inline-block whitespace-nowrap rounded-xl border border-espresso px-3 py-2 text-label font-medium text-ink transition hover:bg-sunken" aria-label="Follow up {{ $invoice->guest?->name }}">Follow up</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <p class="text-caption text-ink-secondary">Invoice otomatis hilang dari daftar ini setelah ditandai lunas di Detail Reservasi.</p>
        </section>

        {{-- Panel / Follow up --}}
        @if ($selected)
            @php
                $number = $selected->whatsAppNumber();
                $message = old('message', $selected->followUpMessage());
                $history = $selected->followUps
                    ->map(fn ($followUp) => ['at' => $followUp->contacted_at, 'text' => 'Dihubungi oleh '.($followUp->admin?->name ?? 'admin'), 'message' => $followUp->message])
                    ->concat($selected->payments->map(fn ($payment) => ['at' => $payment->paid_at, 'text' => ($payment->type === 'dp' ? 'DP ' : 'Pelunasan ').$rupiah($payment->amount).($payment->method === 'on_site' ? ' diterima di tempat' : ' diterima via QRIS'), 'message' => null]))
                    ->sortByDesc('at');
            @endphp
            <section
                class="flex min-w-0 flex-col gap-3 rounded-[20px] border border-line bg-surface/95 p-5 shadow-glass"
                aria-labelledby="follow-up-title"
                x-data="{ editing: @js($errors->has('message')), message: @js($message) }"
            >
                <div>
                    <h2 id="follow-up-title" class="font-display text-title font-medium text-ink">Follow up · {{ $selected->guest?->name }}</h2>
                    <p class="mt-1 text-sm text-ink-secondary">{{ Guest::phoneLabel($selected->guest?->phone) }} · Coffee Omakase {{ $session($selected, 'D j M') }}</p>
                </div>

                <form id="follow-up-form" method="POST" action="{{ route('admin.payments.follow-ups.store', $selected->code) }}" class="flex flex-col gap-2">
                    @csrf
                    <label for="message" class="text-caption uppercase text-ink-secondary">Draft pesan</label>
                    <p x-show="! editing" x-text="message" class="whitespace-pre-line rounded-[14px] border border-line bg-sunken p-4 text-sm leading-normal text-ink">{{ $message }}</p>
                    <textarea id="message" name="message" x-ref="message" x-show="editing" x-cloak x-model="message" rows="9" maxlength="1000" class="w-full rounded-[14px] border-espresso bg-page p-4 text-sm leading-normal text-ink focus:border-espresso focus:ring-espresso">{{ $message }}</textarea>
                    @error('message')
                        <p class="text-caption text-danger">{{ $message }}</p>
                    @enderror
                </form>

                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="editing = ! editing; if (editing) $nextTick(() => $refs.message.focus())" class="rounded-xl border border-espresso px-4 py-[10px] text-label font-medium text-ink transition hover:bg-sunken" x-text="editing ? 'Selesai mengubah' : 'Ubah pesan'">Ubah pesan</button>
                    @if ($number)
                        <a href="https://wa.me/{{ $number }}?text={{ rawurlencode($message) }}" :href="'https://wa.me/{{ $number }}?text=' + encodeURIComponent(message)" target="_blank" rel="noopener" class="rounded-xl bg-espresso px-4 py-[10px] text-label font-medium text-ink-inverse transition hover:opacity-90">Buka di WhatsApp</a>
                    @else
                        <span class="cursor-not-allowed rounded-xl border border-line px-4 py-[10px] text-label font-medium text-ink-disabled" aria-disabled="true">Buka di WhatsApp</span>
                    @endif
                </div>
                @unless ($number)
                    <p class="text-caption text-danger">Nomor WhatsApp tidak valid. Periksa nomor di Data Tamu sebelum menghubungi.</p>
                @endunless

                <div>
                    <h3 class="text-caption uppercase text-ink-secondary">Riwayat follow up</h3>
                    <ul class="mt-2 flex flex-col gap-2">
                        @forelse ($history as $item)
                            <li class="flex items-start justify-between gap-4 text-sm text-ink">
                                @if ($item['message'])
                                    <details class="min-w-0"><summary class="cursor-pointer">{{ $item['text'] }}</summary><p class="mt-1 whitespace-pre-line text-caption text-ink-secondary">{{ $item['message'] }}</p></details>
                                @else
                                    <span>{{ $item['text'] }}</span>
                                @endif
                                <time class="shrink-0 text-caption leading-5 text-ink-secondary">{{ $item['at']?->locale('id')->translatedFormat('j M, H:i') }}</time>
                            </li>
                        @empty
                            <li class="text-sm text-ink-secondary">Belum ada riwayat.</li>
                        @endforelse
                    </ul>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <button type="submit" form="follow-up-form" class="rounded-xl border border-espresso px-4 py-[10px] text-label font-medium text-ink transition hover:bg-sunken">Tandai sudah dihubungi</button>
                    <a href="{{ route('admin.reservations.show', $selected->code) }}" class="text-label font-medium text-ink underline underline-offset-2 hover:opacity-70">Buka detail reservasi</a>
                </div>
            </section>
        @endif
    </div>

    <x-admin.toast />
</x-admin-layout>
