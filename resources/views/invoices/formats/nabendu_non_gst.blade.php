<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice - {{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 9mm 12mm; }
        * { box-sizing: border-box; }
        body {
            font-family: "DejaVu Serif", "DejaVu Sans", serif;
            font-size: 9.5px;
            color: #000000;
            margin: 0;
            padding: 0;
            line-height: 1.25;
        }
        .outer {
            width: 100%;
            border: 1.5px solid #000000;
            border-collapse: collapse;
        }
        .outer td, .outer th {
            border: 1px solid #000000;
            padding: 3px 5px;
            vertical-align: top;
        }
        .center-bold { text-align: center; font-weight: 700; }
        .no-border-table { width: 100%; border-collapse: collapse; }
        .no-border-table td { border: none !important; padding: 1.5px 3px !important; }
        .items-table { width: 100%; border-collapse: collapse; }
        .items-table th, .items-table td {
            border: 1px solid #000000;
            padding: 4px 6px;
            vertical-align: middle;
        }
        .items-table th { font-size: 9px; font-weight: 700; text-align: center; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .bold { font-weight: 700; }
        .signature-img { max-height: 55px; max-width: 180px; display: block; margin: 6px auto; }
    </style>
</head>
<body>
    @php
        $branchIfsc = $company['bank_branch_ifsc'] ?? '';
        $parts = str_contains($branchIfsc, '|')
            ? explode('|', $branchIfsc, 2)
            : (str_contains($branchIfsc, '&') ? explode('&', $branchIfsc, 2) : [$branchIfsc, '']);
        $bankBranch = trim($parts[0] ?? '');
        $bankIfsc = trim($parts[1] ?? '');

        $particularsHeading = $company['default_particulars_prefix'] ?? 'Property Valuation Fees of';
        $distinctItemHeadings = $invoice->items
            ->map(fn ($it) => \App\Support\InvoiceHelper::resolveItemHeading($it, $particularsHeading))
            ->filter()
            ->unique()
            ->values();
        $hasMultipleHeadings = $distinctItemHeadings->count() > 1;
        $headerHeading = $hasMultipleHeadings ? '' : ($distinctItemHeadings->first() ?: $particularsHeading);

        $totalRows = max(6, $invoice->items->count() + ($hasMultipleHeadings ? $distinctItemHeadings->count() : 0));
        $emptyRows = max(0, $totalRows - $invoice->items->count() - ($hasMultipleHeadings ? $distinctItemHeadings->count() : 0));
        $buyerPan = $invoice->buyer_pan ?: (strlen((string) $invoice->buyer_gstin) >= 12 ? substr((string) $invoice->buyer_gstin, 2, 10) : '');
    @endphp

    <div class="center-bold" style="font-size: 13px; text-decoration: underline;">INVOICE</div>
    <div style="text-align: right; font-size: 9px; margin-bottom: 2px;">ORIGINAL</div>

    <table class="outer">
        <!-- Supplier Centered Block -->
        <tr>
            <td colspan="2" class="center-bold" style="font-size: 16px; padding: 6px;">
                {{ strtoupper($company['company_name'] ?? '') }}
            </td>
        </tr>
        @if(!empty($company['address_line']))
            <tr>
                <td colspan="2" class="center-bold" style="font-size: 11px; padding: 5px;">
                    {!! nl2br(e(strtoupper($company['address_line']))) !!}
                </td>
            </tr>
        @endif
        @if(!empty($company['pan']))
            <tr>
                <td colspan="2" class="center-bold" style="font-size: 11px; padding: 3px;">
                    PAN NO. : {{ strtoupper($company['pan']) }}
                </td>
            </tr>
        @endif
        @if(!empty($company['contact_numbers']))
            <tr>
                <td colspan="2" class="center-bold" style="font-size: 11px; padding: 3px;">
                    MOBILE NO.: {{ $company['contact_numbers'] }}
                </td>
            </tr>
        @endif
        @if(!empty($company['emails']))
            <tr>
                <td colspan="2" class="center-bold" style="font-size: 11px; padding: 3px;">
                    MAIL ID : {{ $company['emails'] }}
                </td>
            </tr>
        @endif

        <!-- Spacer band -->
        <tr><td colspan="2" style="height: 5px;"></td></tr>

        <!-- Customer Detail & Invoice Meta -->
        <tr>
            <td style="width: 44%; padding: 0;">
                <table class="no-border-table">
                    <tr>
                        <td colspan="2" class="center-bold" style="border-bottom: 1px solid #000 !important; padding: 3px !important; font-size: 9.5px;">Customer Detail</td>
                    </tr>
                    <tr>
                        <td style="width: 78px;" class="bold">M/S</td>
                        <td>{{ $invoice->buyer_name }}</td>
                    </tr>
                    <tr>
                        <td class="bold">Address</td>
                        <td>{!! nl2br(e($invoice->buyer_address ?: '')) !!}</td>
                    </tr>
                    <tr>
                        <td class="bold">PAN NO.</td>
                        <td>{{ $buyerPan }}</td>
                    </tr>
                    <tr>
                        <td class="bold">Place of<br>Supply</td>
                        <td>{{ $invoice->buyer_state_name ?? '' }}@if(!empty($invoice->buyer_state_code)) ( {{ $invoice->buyer_state_code }} )@endif</td>
                    </tr>
                </table>
            </td>
            <td style="width: 56%; padding: 5px 8px;">
                <table class="no-border-table">
                    <tr>
                        <td style="width: 92px;">INVOICE NO.:</td>
                        <td class="bold">{{ $invoice->invoice_number }}</td>
                        <td style="width: 52px;">DATE :</td>
                        <td class="bold text-right">{{ $invoice->invoice_date->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td>REF NO.:</td>
                        <td colspan="3" class="bold">{{ $invoice->reference_no_date ?: '' }}</td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- Spacer band -->
        <tr><td colspan="2" style="height: 5px;"></td></tr>

        <!-- Line Items -->
        <tr>
            <td colspan="2" style="padding: 0;">
                <table class="items-table">
                    <thead>
                        <tr>
                            <th style="width: 8%;">Sr.<br>No.</th>
                            <th style="width: 68%;">Name of Product / Service</th>
                            <th style="width: 24%;">Amount (Rs.)</th>
                        </tr>
                        <tr>
                            <th></th>
                            <th style="font-size: 10px;">{{ $headerHeading }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $lastHeading = null; @endphp
                        @foreach($invoice->items as $item)
                            @php
                                $itemHeading = \App\Support\InvoiceHelper::resolveItemHeading($item, $particularsHeading);
                                $displayTitle = \App\Support\InvoiceHelper::stripParticularsPrefix($item->particulars, $itemHeading ?: $particularsHeading);
                            @endphp
                            @if($hasMultipleHeadings && $itemHeading !== null && $itemHeading !== $lastHeading)
                                @php $lastHeading = $itemHeading; @endphp
                                <tr>
                                    <td></td>
                                    <td class="bold" style="font-size: 10.5px;">{{ $itemHeading }}</td>
                                    <td></td>
                                </tr>
                            @endif
                            <tr>
                                <td class="text-center">{{ $item->sl_no }}</td>
                                <td style="font-size: 12px;">{!! nl2br(e($displayTitle)) !!}</td>
                                <td class="text-right" style="font-size: 12px;">{{ number_format((float) $item->total_amount, 2) }}</td>
                            </tr>
                        @endforeach

                        @for($i = 0; $i < $emptyRows; $i++)
                            <tr>
                                <td style="height: 16px;">&nbsp;</td>
                                <td></td>
                                <td></td>
                            </tr>
                        @endfor

                        <tr>
                            <td colspan="2" class="text-right bold" style="font-size: 11px;">Total</td>
                            <td class="text-right bold" style="font-size: 13px;">{{ number_format((float) $invoice->total_amount, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>

        <!-- Spacer -->
        <tr><td colspan="2" style="height: 5px;"></td></tr>

        <!-- Total in words -->
        <tr>
            <td colspan="2" class="text-right" style="padding: 4px 8px 10px 8px;">
                <div style="font-size: 11px;">Total in words</div>
                <div class="bold" style="font-size: 12px; margin-top: 2px;">{{ $amountInWords }}</div>
            </td>
        </tr>

        <!-- Bank Details, Terms & Signatory -->
        <tr>
            <td style="width: 44%; padding: 0;">
                <table class="no-border-table">
                    <tr>
                        <td colspan="2" class="center-bold" style="border-bottom: 1px solid #000 !important; padding: 3px !important;">Bank Details</td>
                    </tr>
                    <tr><td style="width: 82px;">Name</td><td>{{ $company['bank_name'] ?? '' }}</td></tr>
                    <tr><td>Branch</td><td>{{ $bankBranch }}</td></tr>
                    <tr><td>Acc. Number</td><td class="bold">{{ $company['bank_account_number'] ?? '' }}</td></tr>
                    <tr><td>IFSC</td><td class="bold">{{ $bankIfsc }}</td></tr>
                </table>
                <div style="border-top: 1px solid #000; padding: 3px 4px;">
                    <table class="no-border-table">
                        <tr><td style="width: 82px;">PAN NO.</td><td class="bold">{{ $company['pan'] ?? '' }}</td></tr>
                        <tr><td>VENDOR<br>ID:</td><td class="bold">{{ $company['swift_or_vendor_id'] ?? '' }}</td></tr>
                    </table>
                </div>
                <div style="border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px;" class="center-bold">
                    Terms and Conditions
                </div>
                <div style="padding: 4px 6px; font-size: 8.5px; min-height: 50px;">
                    {!! nl2br(e($company['terms_and_conditions'] ?? ($company['jurisdiction_text'] ?? ''))) !!}
                </div>
            </td>
            <td style="width: 56%; padding: 0;">
                <div style="text-align: right; padding: 3px 6px; font-size: 9px; height: 46px;">(E &amp; O.E.)</div>
                <div style="border-top: 1px solid #000; text-align: center; padding: 4px 6px;">
                    <div style="font-size: 8px; font-weight: 700;">Certified that the particulars given above are true and correct.</div>
                    <div class="bold" style="font-size: 10px; margin-top: 2px;">For {{ strtoupper($company['company_name'] ?? '') }}</div>
                    @if($signatureDataUri)
                        <img src="{{ $signatureDataUri }}" alt="Signature" class="signature-img">
                    @else
                        <div style="height: 62px;"></div>
                    @endif
                </div>
                <div style="border-top: 1px solid #000; text-align: center; padding: 3px; font-size: 8.5px; font-weight: 700;">
                    Authorised Signatory
                </div>
            </td>
        </tr>
    </table>
</body>
</html>
