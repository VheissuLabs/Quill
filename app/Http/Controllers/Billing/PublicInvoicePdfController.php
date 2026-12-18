<?php

namespace App\Http\Controllers\Billing;

use App\Actions\Billing\RenderInvoicePdf;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Response;

class PublicInvoicePdfController extends Controller
{
    public function __invoke(Invoice $invoice, RenderInvoicePdf $renderInvoicePdf): Response
    {
        throw_if($invoice->sent_at === null, ModelNotFoundException::class);

        return $renderInvoicePdf->handle($invoice)->download($invoice->pdfFilename());
    }
}
