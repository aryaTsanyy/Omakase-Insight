<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFollowUpRequest;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * "Invoice & follow up" (Figma "Admin / Invoice dan Follow Up" 121:3413, nomor WA tidak valid 157:5781): Omakase
 * reservations that still owe the rest, and a WhatsApp reminder per guest. The owner sends the message in WhatsApp
 * and then records it here; an invoice leaves the list once it is marked paid in Detail Reservasi.
 */
class InvoiceController extends Controller
{
    /**
     * The list, with the first invoice nobody contacted yet opened on the right.
     */
    public function index(): View
    {
        $invoices = $this->invoices();

        return $this->page($invoices, $invoices->first(fn (Reservation $invoice): bool => $invoice->followUps->isEmpty()) ?? $invoices->first());
    }

    /**
     * The list with one invoice opened. An invoice that is paid or cancelled in the meantime goes back to the list.
     */
    public function show(Reservation $reservation): View|RedirectResponse
    {
        $invoices = $this->invoices();
        $selected = $invoices->firstWhere('id', $reservation->id);

        if ($selected === null) {
            return redirect()->route('admin.payments.index')
                ->withErrors(['invoice' => "Reservasi {$reservation->code} tidak ada di daftar invoice belum lunas."]);
        }

        return $this->page($invoices, $selected);
    }

    /**
     * "Tandai sudah dihubungi": keep the message that was sent, by whom and when.
     */
    public function store(StoreFollowUpRequest $request, Reservation $reservation): RedirectResponse
    {
        $reservation->followUps()->create([
            'admin_id' => $request->user()->id,
            'message' => $request->validated('message'),
            'contacted_at' => now(),
        ]);

        return redirect()->route('admin.payments.show', $reservation)
            ->with('success', 'Follow up '.$reservation->guest->name.' tercatat');
    }

    /**
     * Unpaid invoices, soonest session first, each with its latest follow ups on top.
     *
     * @return Collection<int, Reservation>
     */
    private function invoices(): Collection
    {
        return Reservation::query()
            ->unpaidInvoices()
            ->with(['guest', 'seats', 'followUps' => fn ($query) => $query->with('admin')->latest('contacted_at')->latest('id')])
            ->orderBy('date')
            ->orderBy('start_time')
            ->orderBy('id')
            ->get();
    }

    /**
     * @param  Collection<int, Reservation>  $invoices
     */
    private function page(Collection $invoices, ?Reservation $selected): View
    {
        return view('admin.payments.index', [
            'invoices' => $invoices,
            'selected' => $selected?->load(['payments' => fn ($query) => $query->where('status', 'success')->latest('paid_at')]),
            'totalRemaining' => $invoices->sum(fn (Reservation $invoice): int => $invoice->remainingAmount()),
            'notContacted' => $invoices->filter(fn (Reservation $invoice): bool => $invoice->followUps->isEmpty())->count(),
        ]);
    }
}
