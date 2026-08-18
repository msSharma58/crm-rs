<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $payment->receipt_no }}</title>
    <style>
        @page { size: A5 landscape; margin: 10mm; }
        * { box-sizing: border-box; }
        body { font-family: "DejaVu Sans", "Noto Sans Devanagari", Arial, sans-serif; color: #111; margin: 0; padding: 16px; background: #f5f5f5; }
        .sheet { max-width: 760px; margin: 0 auto; background: #fff; padding: 24px 28px; border: 1px solid #d4d4d4; }
        .head { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #111; padding-bottom: 12px; }
        .org-name { font-size: 20px; font-weight: 700; margin: 0 0 4px; }
        .org-meta { font-size: 11px; line-height: 1.5; color: #444; }
        .doc-title { text-align: right; }
        .doc-title h2 { margin: 0; font-size: 16px; letter-spacing: 1px; }
        .doc-title .np { font-size: 12px; color: #555; }
        .meta-grid { display: flex; justify-content: space-between; margin: 14px 0; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; font-size: 12px; margin-top: 8px; }
        th, td { border: 1px solid #ccc; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background: #f0f0f0; width: 34%; font-weight: 600; }
        .amount { font-size: 18px; font-weight: 700; }
        .words { font-style: italic; font-size: 12px; }
        .sign { display: flex; justify-content: space-between; margin-top: 48px; font-size: 11px; }
        .sign div { border-top: 1px solid #666; padding-top: 4px; width: 42%; text-align: center; }
        .foot { margin-top: 18px; font-size: 10px; color: #666; text-align: center; }
        .actions { max-width: 760px; margin: 0 auto 12px; text-align: right; }
        button { padding: 8px 16px; font-size: 13px; cursor: pointer; }
        @media print { body { background: #fff; padding: 0; } .actions { display: none; } .sheet { border: 0; } }
    </style>
</head>
<body>
<div class="actions"><button onclick="window.print()">Print / Save as PDF</button></div>

<div class="sheet">
    <div class="head">
        <div>
            <p class="org-name">{{ $organization->name }}</p>
            <div class="org-meta">
                @if ($organization->address){{ $organization->address }}@if ($organization->city), {{ $organization->city }}@endif<br>@endif
                @if ($organization->phone)Tel: {{ $organization->phone }}@endif
                @if ($organization->email) &middot; {{ $organization->email }}@endif<br>
                @if ($organization->pan_no)PAN: {{ $organization->pan_no }}@endif
                @if ($organization->vat_no) &middot; VAT: {{ $organization->vat_no }}@endif
            </div>
        </div>
        <div class="doc-title">
            <h2>PAYMENT RECEIPT</h2>
            <div class="np">भुक्तानी रसिद</div>
        </div>
    </div>

    <div class="meta-grid">
        <div>
            <strong>Receipt No:</strong> {{ $payment->receipt_no ?? '—' }}<br>
            <strong>Fiscal Year (आ.व.):</strong> {{ $payment->fiscal_year ?? '—' }}
        </div>
        <div style="text-align:right">
            <strong>Date (मिति):</strong> {{ $bsDate ?? '—' }} B.S.<br>
            <span style="color:#666">{{ $payment->paid_at?->format('d M Y') ?? '—' }} A.D.</span>
        </div>
    </div>

    <table>
        <tr>
            <th>Received from (प्राप्त गरेको)</th>
            <td>
                {{ $payment->customer?->name ?? '—' }}
                @if ($payment->customer?->phone)<br><span style="color:#555">{{ $phone }}</span>@endif
            </td>
        </tr>
        <tr>
            <th>Against booking (बुकिङ)</th>
            <td>
                {{ $payment->booking?->code ?? '—' }}
                @if ($payment->booking?->project){{ ' · '.$payment->booking->project->name }}@endif
                @if ($payment->booking?->unit){{ ' · Unit '.$payment->booking->unit->code }}@endif
            </td>
        </tr>
        @if ($payment->paymentSchedule)
        <tr>
            <th>Installment (किस्ता)</th>
            <td>{{ $payment->paymentSchedule->label }}</td>
        </tr>
        @endif
        <tr>
            <th>Payment mode (भुक्तानी माध्यम)</th>
            <td>{{ ucfirst((string) $payment->method) }}</td>
        </tr>
        <tr>
            <th>Amount (रकम)</th>
            <td class="amount">{{ $amount }}</td>
        </tr>
        <tr>
            <th>In words (अक्षरेपी)</th>
            <td class="words">{{ $amountInWords }}</td>
        </tr>
        @if ($payment->notes)
        <tr>
            <th>Remarks (कैफियत)</th>
            <td>{{ $payment->notes }}</td>
        </tr>
        @endif
    </table>

    <div class="sign">
        <div>Received by (बुझिलिने)<br>{{ $payment->recorder?->name ?? '' }}</div>
        <div>Authorised signature (अधिकृत दस्तखत)</div>
    </div>

    <p class="foot">
        Computer-generated receipt. Valid without signature only when issued from {{ $organization->name }} CRM.
        @if ($payment->status !== 'completed') &middot; Status: {{ strtoupper((string) $payment->status) }} @endif
    </p>
</div>
</body>
</html>
