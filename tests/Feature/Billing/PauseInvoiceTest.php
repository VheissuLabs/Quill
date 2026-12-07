<?php

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Organization;
use App\Models\User;
use Carbon\CarbonImmutable;

function scheduledInvoice(string $role = 'Admin', array $attributes = []): array
{
    $organization = Organization::factory()->create();
    $user = User::factory()->create();
    $organization->addMember($user, $role);
    $client = Client::factory()->for($organization)->create();

    $invoice = Invoice::factory()->for($organization)->for($client)
        ->cycle(CarbonImmutable::now()->subWeek(), CarbonImmutable::now()->addWeek())
        ->create($attributes);

    return [$invoice, $user];
}

test('a manager can pause and resume an invoice that sends automatically', function () {
    [$invoice, $admin] = scheduledInvoice();

    $this->actingAs($admin)->post(route('invoices.pause.store', [$invoice->organization, $invoice]))->assertRedirect();
    expect($invoice->fresh()->paused_at)->not->toBeNull();

    $this->actingAs($admin)->delete(route('invoices.pause.destroy', [$invoice->organization, $invoice]))->assertRedirect();
    expect($invoice->fresh()->paused_at)->toBeNull();
});

test('an invoice that does not send automatically cannot be paused', function () {
    [$invoice, $admin] = scheduledInvoice(attributes: ['closes_at' => null]);

    $this->actingAs($admin)->post(route('invoices.pause.store', [$invoice->organization, $invoice]))->assertForbidden();
});

test('a sent invoice cannot be paused', function () {
    [$invoice, $admin] = scheduledInvoice(attributes: ['sent_at' => now()]);

    $this->actingAs($admin)->post(route('invoices.pause.store', [$invoice->organization, $invoice]))->assertForbidden();
});

test('members without billing access cannot pause', function () {
    [$invoice, $member] = scheduledInvoice('Member');

    $this->actingAs($member)->post(route('invoices.pause.store', [$invoice->organization, $invoice]))->assertForbidden();
});
