<?php

namespace App\Actions\Billing;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as InvoicePdf;
use Illuminate\Support\Facades\Storage;

class RenderInvoicePdf
{
    public function handle(Invoice $invoice): InvoicePdf
    {
        $invoice->loadMissing(['organization', 'client', 'contact', 'lines.issue.project', 'payments']);
        $organization = $invoice->organization;

        return Pdf::loadView('invoices.pdf', [
            'invoice' => $invoice,
            'organization' => $organization,
            'logo' => $this->logo($invoice),
            'fromAddress' => $organization->billingAddress()?->lines() ?? [],
            'clientAddress' => $invoice->client->billingAddress()?->lines() ?? [],
            'isVoid' => $invoice->status === InvoiceStatus::Void,
            'isPaid' => $invoice->status === InvoiceStatus::Paid,
            'paymentInstructions' => $invoice->status === InvoiceStatus::Paid ? null : $organization->billingSettings()->payment_instructions,
        ])->setPaper('letter');
    }

    public function logo(Invoice $invoice): ?string
    {
        $path = $invoice->organization->logo_path;

        if ($path === null || ! Storage::exists($path)) {
            return null;
        }

        return 'data:'.Storage::mimeType($path).';base64,'.base64_encode((string) Storage::get($path));
    }
}
