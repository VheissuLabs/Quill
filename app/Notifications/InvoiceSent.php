<?php

namespace App\Notifications;

use App\Actions\Billing\RenderInvoicePdf;
use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;

#[DeleteWhenMissingModels]
class InvoiceSent extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Invoice $invoice)
    {
        $this->afterCommit();
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $organization = $this->invoice->organization;
        $data = [
            'organization' => $organization->name,
            'number' => $this->invoice->number,
            'total' => $this->money($this->invoice->total),
            'dueDate' => $this->invoice->due_date->toFormattedDateString(),
            'amountDue' => $this->money($this->invoice->amountDue()),
            'url' => $this->invoice->publicUrl(),
        ];

        $message = (new MailMessage)
            ->from(config('mail.from.address'), $organization->name)
            ->subject(__('Invoice :number from :organization', ['number' => $this->invoice->number, 'organization' => $organization->name]))
            ->view('mail.invoice-sent', $data)
            ->text('mail.invoice-sent-text', $data)
            ->attachData(app(RenderInvoicePdf::class)->handle($this->invoice)->output(), $this->invoice->pdfFilename(), ['mime' => 'application/pdf']);

        foreach ($this->invoice->cc_emails ?? [] as $address) {
            $message->cc($address);
        }

        return $message;
    }

    public function money(float|int|string $amount): string
    {
        return '$'.number_format((float) $amount, 2);
    }
}
