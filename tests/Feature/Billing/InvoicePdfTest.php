<?php

use App\Enums\LineUnit;
use App\Models\Client;
use App\Models\ClientContact;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\InvoiceSent;
use Illuminate\Notifications\AnonymousNotifiable;

function pdfInvoice(string $role = 'Admin', string $state = 'create'): array
{
    $organization = Organization::factory()->create(['name' => 'Acme Studio']);
    $user = User::factory()->create();
    $organization->addMember($user, $role);
    $client = Client::factory()->for($organization)->create();
    $contact = ClientContact::factory()->for($client)->create();

    $factory = Invoice::factory()->for($organization)->for($client)->state(['contact_id' => $contact->id]);
    $invoice = $state === 'create' ? $factory->create() : $factory->{$state}()->create();
    $invoice->lines()->create(['description' => 'Development', 'quantity' => '10', 'unit' => LineUnit::Hours, 'rate' => '100.00']);
    $invoice->recalculate();

    return [$invoice->fresh(), $user];
}

test('a manager downloads an invoice as a PDF', function () {
    [$invoice, $admin] = pdfInvoice();

    $response = $this->actingAs($admin)->get(route('invoices.pdf', [$invoice->organization, $invoice]));

    $response->assertOk()
        ->assertHeader('content-type', 'application/pdf')
        ->assertDownload("{$invoice->number}.pdf");
    expect($response->getContent())->toStartWith('%PDF');
});

test('members without billing access cannot download the PDF', function () {
    [$invoice, $member] = pdfInvoice('Member');

    $this->actingAs($member)->get(route('invoices.pdf', [$invoice->organization, $invoice]))->assertForbidden();
});

test('the client downloads a sent invoice as a PDF from its public link', function () {
    [$invoice] = pdfInvoice(state: 'sent');

    $this->get(route('invoices.public.pdf', $invoice->public_token))
        ->assertOk()
        ->assertDownload("{$invoice->number}.pdf");
});

test('an unsent invoice has no public PDF', function () {
    [$invoice] = pdfInvoice();

    $this->get(route('invoices.public.pdf', $invoice->public_token))->assertNotFound();
});

test('the invoice email carries the PDF', function () {
    [$invoice] = pdfInvoice(state: 'sent');

    $mail = (new InvoiceSent($invoice))->toMail(new AnonymousNotifiable);

    expect($mail->rawAttachments)->toHaveCount(1)
        ->and($mail->rawAttachments[0]['name'])->toBe("{$invoice->number}.pdf")
        ->and($mail->rawAttachments[0]['options']['mime'])->toBe('application/pdf')
        ->and($mail->rawAttachments[0]['data'])->toStartWith('%PDF');
});
