<?php

namespace App\Http\Controllers\Billing;

use App\Actions\Billing\RenderInvoicePdf;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Organization;
use Illuminate\Http\Response;

class InvoicePdfController extends Controller
{
    public function __invoke(Organization $currentOrganization, Invoice $invoice, RenderInvoicePdf $renderInvoicePdf): Response
    {
        return $renderInvoicePdf->handle($invoice)->download($invoice->pdfFilename());
    }
}
