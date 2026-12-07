<?php

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Organization;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class InvoicePauseController extends Controller
{
    public function store(Organization $currentOrganization, Invoice $invoice): RedirectResponse
    {
        $invoice->pause();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invoice paused. It will not send automatically.')]);

        return to_route('invoices.show', ['invoice' => $invoice->id]);
    }

    public function destroy(Organization $currentOrganization, Invoice $invoice): RedirectResponse
    {
        $invoice->resume();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Invoice resumed. It will send automatically.')]);

        return to_route('invoices.show', ['invoice' => $invoice->id]);
    }
}
