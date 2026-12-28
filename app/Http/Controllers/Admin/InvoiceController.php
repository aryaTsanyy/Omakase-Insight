<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFollowUpRequest;
use App\Models\Reservation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(): View
    {
        $invoices = $this->invoices();

        return $this->page($invoices, $invoices->first(fn (Reservation $invoice): bool => $invoice->followUps->isEmpty()) ?? $invoices->first());
    }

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

    private function page(Collection $invoices, ?Reservation $selected): View
    {
        return view('admin.payments.index', [
            'invoices' => $invoices,
            'selected' => $selected?->load(['payments' => fn ($query) => $query->where('status', 'success')->latest('paid_at')]),
            'totalRemaining' => $invoices->sum->remainingAmount(),
            'notContacted' => $invoices->filter(fn (Reservation $invoice): bool => $invoice->followUps->isEmpty())->count(),
        ]);
    }
}
