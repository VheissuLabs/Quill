<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $invoice->number }}</title>
    <style>
        @page { margin: 48px 52px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #111827; line-height: 1.45; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; padding: 0; }
        .muted { color: #6b7280; }
        .right { text-align: right; }
        .strong { font-weight: bold; }
        .number { font-size: 20px; font-weight: bold; }
        .logo { width: 48px; height: 48px; margin-right: 12px; }
        .section { margin-top: 28px; }
        .label { color: #6b7280; padding-right: 12px; white-space: nowrap; }
        .lines th { text-align: left; font-weight: bold; border-bottom: 1px solid #111827; padding: 6px 0; }
        .lines td { border-bottom: 1px solid #e5e7eb; padding: 7px 0; }
        .lines .num { text-align: right; white-space: nowrap; padding-left: 12px; }
        .lines .date { white-space: nowrap; padding-right: 12px; color: #6b7280; }
        .reference { font-size: 8.5px; color: #6b7280; }
        .totals { width: 260px; margin-left: auto; }
        .totals td { padding: 3px 0; }
        .totals .due td { border-top: 1px solid #111827; padding-top: 6px; font-size: 12px; font-weight: bold; }
        .banner { border: 1px solid #111827; padding: 8px 10px; font-weight: bold; }
        .instructions { white-space: pre-line; }
    </style>
</head>
<body>
    @if ($isVoid)
        <div class="banner" style="margin-bottom: 20px;">{{ __('This invoice has been voided and is no longer payable.') }}</div>
    @endif

    <table>
        <tr>
            <td>
                <table style="width: auto;">
                    <tr>
                        @if ($logo)
                            <td><img src="{{ $logo }}" class="logo" alt=""></td>
                        @endif
                        <td>
                            <div class="strong">{{ $organization->name }}</div>
                            @foreach ($fromAddress as $line)
                                <div class="muted">{{ $line }}</div>
                            @endforeach
                        </td>
                    </tr>
                </table>
            </td>
            <td class="right">
                <div class="number">{{ $invoice->number }}</div>
                <div class="muted">{{ $invoice->status->label() }}</div>
            </td>
        </tr>
    </table>

    <table class="section">
        <tr>
            <td style="width: 55%;">
                <div class="muted">{{ __('Billed to') }}</div>
                <div class="strong">{{ $invoice->client->name }}</div>
                @foreach ($clientAddress as $line)
                    <div>{{ $line }}</div>
                @endforeach
                @if ($invoice->contact?->name)
                    <div>{{ $invoice->contact->name }}</div>
                @endif
                @if ($invoice->contact?->email)
                    <div>{{ $invoice->contact->email }}</div>
                @endif
            </td>
            <td>
                <table style="width: auto; margin-left: auto;">
                    <tr><td class="label">{{ __('Issued') }}</td><td>{{ $invoice->issue_date->format('M j, Y') }}</td></tr>
                    <tr><td class="label">{{ __('Due') }}</td><td>{{ $invoice->due_date->format('M j, Y') }}</td></tr>
                    @if ($invoice->service_period_start)
                        <tr>
                            <td class="label">{{ __('Service period') }}</td>
                            <td>
                                {{ $invoice->service_period_start->format('M j, Y') }}
                                @if ($invoice->service_period_end)
                                    {{ __('to') }} {{ $invoice->service_period_end->format('M j, Y') }}
                                @endif
                            </td>
                        </tr>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <table class="section lines">
        <thead>
            <tr>
                <th>{{ __('Date') }}</th>
                <th>{{ __('Description') }}</th>
                <th class="num">{{ __('Qty') }}</th>
                <th class="num">{{ __('Rate') }}</th>
                <th class="num">{{ __('Amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->lines as $line)
                <tr>
                    <td class="date">{{ $line->completed_at?->format('M j') }}</td>
                    <td>
                        <div>{{ $line->description }}</div>
                        @if ($line->issue?->reference() || $line->reference_url)
                            <div class="reference">{{ $line->issue?->reference() ?? $line->reference_url }}</div>
                        @endif
                    </td>
                    <td class="num">{{ $line->quantity }} {{ $line->unit->value }}</td>
                    <td class="num">${{ number_format((float) $line->rate, 2) }}</td>
                    <td class="num">${{ number_format((float) $line->amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="section totals">
        <tr><td>{{ __('Subtotal') }}</td><td class="right">${{ number_format((float) $invoice->subtotal, 2) }}</td></tr>
        @if ((float) $invoice->tax_amount > 0)
            <tr><td>{{ __('Tax') }}</td><td class="right">${{ number_format((float) $invoice->tax_amount, 2) }}</td></tr>
        @endif
        @if ((float) $invoice->discount_amount > 0)
            <tr><td>{{ __('Discount') }}</td><td class="right">-${{ number_format((float) $invoice->discount_amount, 2) }}</td></tr>
        @endif
        <tr class="strong"><td>{{ __('Total') }}</td><td class="right">${{ number_format((float) $invoice->total, 2) }}</td></tr>
        @if ((float) $invoice->deposit_amount > 0)
            <tr><td>{{ __('Deposit') }}</td><td class="right">${{ number_format((float) $invoice->deposit_amount, 2) }}</td></tr>
        @endif
        @foreach ($invoice->payments as $payment)
            <tr>
                <td>{{ __('Paid :date, :method', ['date' => $payment->paid_on->format('M j, Y'), 'method' => $payment->method->label()]) }}</td>
                <td class="right">${{ number_format((float) $payment->amount, 2) }}</td>
            </tr>
        @endforeach
        <tr class="due"><td>{{ __('Amount due') }}</td><td class="right">${{ number_format((float) $invoice->amountDue(), 2) }}</td></tr>
    </table>

    @if ($isPaid)
        <div class="section banner">{{ __('Paid — thank you') }}</div>
    @endif

    @if ($paymentInstructions)
        <div class="section">
            <div class="strong">{{ __('How to pay') }}</div>
            <div class="instructions">{{ $paymentInstructions }}</div>
        </div>
    @endif
</body>
</html>
