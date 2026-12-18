<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Tax Invoice - {{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 11mm 11mm; }
        * { box-sizing: border-box; }
        body {
            font-family: "DejaVu Serif", "DejaVu Sans", serif;
            font-size: 9.5px;
            color: #000000;
            margin: 0;
            padding: 0;
            line-height: 1.3;
        }
        .outer {
            width: 100%;
            border: 1.5px solid #000000;
            border-collapse: collapse;
        }
        .outer > tbody > tr > td {
            border: 1px solid #000000;
            padding: 0;
            vertical-align: top;
        }
        .center-bold { text-align: center; font-weight: 700; }
        .no-border-table { width: 100%; border-collapse: collapse; }
        .no-border-table td { border: none; padding: 1.5px 4px; vertical-align: top; }
        .items-table { width: 100%; border-collapse: collapse; }
        .items-table th, .items-table td {
            border: 1px solid #000000;
            padding: 3px 4px;
            vertical-align: middle;
        }
        .items-table th { font-size: 8.5px; font-weight: 700; text-align: center; }
        .summary-table { width: 100%; border-collapse: collapse; }
        .summary-table td {
            border-bottom: 1px solid #000000;
            border-right: 1px solid #000000;
            padding: 3px 6px;
            font-size: 9.5px;
        }
        .summary-table td:last-child { border-right: none; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .bold { font-weight: 700; }
        .signature-img { max-height: 95px; max-width: 240px; display: block; margin: 4px auto; }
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

        $sac = $company['default_sac_code'] ?? '998331';
        $cgstRate = (float) $invoice->cgst_rate > 0 ? $invoice->cgst_rate : round(((float) $invoice->gst_rate) / 2, 2);
        $sgstRate = (float) $invoice->sgst_rate > 0 ? $invoice->sgst_rate : round(((float) $invoice->gst_rate) / 2, 2);
        $igstRate = (float) $invoice->igst_rate > 0 ? $invoice->igst_rate : (float) $invoice->gst_rate;
        $particularsHeading = $company['default_particulars_prefix'] ?? 'Property Valuation Fees of';
        $distinctItemHeadings = $invoice->items
            ->map(fn ($it) => \App\Support\InvoiceHelper::resolveItemHeading($it, $particularsHeading))
            ->filter()
            ->unique()
            ->values();
        $hasMultipleHeadings = $distinctItemHeadings->count() > 1;
        $headerHeading = $hasMultipleHeadings ? '' : ($distinctItemHeadings->first() ?: $particularsHeading);

        $totalRows = max(10, $invoice->items->count() + ($hasMultipleHeadings ? $distinctItemHeadings->count() : 0));
        $emptyRows = max(0, $totalRows - $invoice->items->count() - ($hasMultipleHeadings ? $distinctItemHeadings->count() : 0));
    @endphp

    <div class="center-bold" style="font-size: 12px; text-decoration: underline;">TAX INVOICE</div>
    <div style="text-align: right; font-size: 9px; margin-bottom: 2px;">ORIGINAL</div>

    <table class="outer">
        <!-- Supplier Header -->
        <tr>
            <td colspan="2" class="center-bold" style="font-size: 16px; padding: 6px;">
                {{ strtoupper($company['company_name'] ?? '') }}
            </td>
        </tr>
        @if(!empty($company['gstin']))
            <tr>
                <td colspan="2" class="center-bold" style="font-size: 11px; padding: 4px;">
                    GSTIN : {{ strtoupper($company['gstin']) }}
                </td>
            </tr>
        @endif
        @if(!empty($company['address_line']))
            <tr>
                <td colspan="2" class="center-bold" style="font-size: 9.5px; padding: 3px;">
                    {!! nl2br(e($company['address_line'])) !!}
                </td>
            </tr>
        @endif

        <tr><td colspan="2" style="height: 8px;"></td></tr>

        <!-- Customer Detail & Invoice Metadata -->
        <tr>
            <td style="width: 40%; padding: 0;">
                <table class="no-border-table">
                    <tr>
                        <td colspan="2" class="center-bold" style="border-bottom: 1px solid #000; padding: 3px; font-size: 9px;">Customer Detail</td>
                    </tr>
                    <tr>
                        <td style="width: 72px;" class="bold">M/S</td>
                        <td>{{ $invoice->buyer_name }}</td>
                    </tr>
                    <tr>
                        <td class="bold">Address</td>
                        <td>{!! nl2br(e($invoice->buyer_address ?: '')) !!}</td>
                    </tr>
                    <tr>
                        <td class="bold">PHONE</td>
                        <td>{{ $invoice->buyer_phone ?: '' }}</td>
                    </tr>
                    <tr>
                        <td class="bold">GSTIN</td>
                        <td>{{ $invoice->buyer_gstin ?: '' }}</td>
                    </tr>
                    <tr>
                        <td class="bold">Place of<br>Supply</td>
                        <td>{{ $invoice->buyer_state_name ?? '' }}@if(!empty($invoice->buyer_state_code)) ( {{ $invoice->buyer_state_code }} )@endif</td>
                    </tr>
                </table>
            </td>
            <td style="width: 60%; padding: 5px 8px;">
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

        <tr><td colspan="2" style="height: 8px;"></td></tr>

        <!-- Items Table -->
        <tr>
            <td colspan="2" style="padding: 0;">
                <table class="items-table">
                    <thead>
                        <tr>
                            <th style="width: 4%;">Sr.<br>No.</th>
                            <th style="width: 28%;">Name of Product / Service</th>
                            <th style="width: 11%;">HSN ({{ $sac }})</th>
                            <th style="width: 10%;">Taxable Value</th>
                            <th style="width: 9%;">CGST ({{ rtrim(rtrim(number_format((float) $cgstRate, 2, '.', ''), '0'), '.') }}%)</th>
                            <th style="width: 9%;">SGST ({{ rtrim(rtrim(number_format((float) $sgstRate, 2, '.', ''), '0'), '.') }}%)</th>
                            <th style="width: 9%;">IGST ({{ rtrim(rtrim(number_format((float) $igstRate, 2, '.', ''), '0'), '.') }}%)</th>
                            <th style="width: 9%;">OTHERS</th>
                            <th style="width: 11%;">Total</th>
                        </tr>
                        <tr>
                            <th></th>
                            <th>{{ $headerHeading }}</th>
                            <th>FILE NO.</th>
                            <th></th><th></th><th></th><th></th><th></th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $lastHeading = null; @endphp
                        @foreach($invoice->items as $item)
                            @php
                                $itemHeading = \App\Support\InvoiceHelper::resolveItemHeading($item, $particularsHeading);
                                $displayTitle = \App\Support\InvoiceHelper::stripParticularsPrefix($item->particulars, $itemHeading ?: $particularsHeading);
                                $fileNo = $item->work?->custom_id ?: '';
                            @endphp
                            @if($hasMultipleHeadings && $itemHeading !== null && $itemHeading !== $lastHeading)
                                @php $lastHeading = $itemHeading; @endphp
                                <tr>
                                    <td></td>
                                    <td class="bold">{{ $itemHeading }}</td>
                                    <td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                                </tr>
                            @endif
                            <tr>
                                <td class="text-center">{{ $item->sl_no }}</td>
                                <td>{!! nl2br(e($displayTitle)) !!}</td>
                                <td class="text-center">{{ $fileNo }}</td>
                                <td class="text-right">{{ number_format((float) $item->taxable_amount, 2) }}</td>
                                <td class="text-right">{{ (float) $item->cgst_amount > 0 ? number_format((float) $item->cgst_amount, 2) : '' }}</td>
                                <td class="text-right">{{ (float) $item->sgst_amount > 0 ? number_format((float) $item->sgst_amount, 2) : '' }}</td>
                                <td class="text-right">{{ (float) $item->igst_amount > 0 ? number_format((float) $item->igst_amount, 2) : '' }}</td>
                                <td class="text-right"></td>
                                <td class="text-right">{{ number_format((float) $item->total_amount, 2) }}</td>
                            </tr>
                        @endforeach

                        @for($i = 0; $i < $emptyRows; $i++)
                            <tr>
                                <td style="height: 15px;">&nbsp;</td>
                                <td></td><td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                            </tr>
                        @endfor

                        <tr class="bold">
                            <td colspan="3" class="text-right" style="font-size: 10.5px;">Total</td>
                            <td class="text-right">{{ number_format((float) $invoice->taxable_value, 2) }}</td>
                            <td class="text-right">{{ number_format((float) $invoice->cgst_amount, 2) }}</td>
                            <td class="text-right">{{ number_format((float) $invoice->sgst_amount, 2) }}</td>
                            <td class="text-right">{{ number_format((float) $invoice->igst_amount, 2) }}</td>
                            <td class="text-right">0.00</td>
                            <td class="text-right">{{ number_format((float) $invoice->total_amount, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>

        <tr><td colspan="2" style="height: 8px;"></td></tr>

        <!-- Bottom Two Columns: Left (Words + Bank + Terms) / Right (Tax Summary + Signatory) -->
        <tr>
            <td style="width: 44%; padding: 0;">
                <div style="border-bottom: 1px solid #000; padding: 3px;" class="center-bold">Total in words</div>
                <div style="border-bottom: 1px solid #000; padding: 14px 6px; text-align: center; font-size: 12px;">
                    {{ $amountInWords }}
                </div>

                <div style="border-bottom: 1px solid #000; padding: 3px;" class="center-bold">Bank Details</div>
                <table class="no-border-table">
                    <tr><td style="width: 80px;">Name</td><td>{{ $company['bank_name'] ?? '' }}</td></tr>
                    <tr><td>Branch</td><td>{{ $bankBranch }}</td></tr>
                    <tr><td>Acc. Number</td><td class="bold">{{ $company['bank_account_number'] ?? '' }}</td></tr>
                    <tr><td>IFSC</td><td class="bold">{{ $bankIfsc }}</td></tr>
                </table>
                <div style="border-top: 1px solid #000; padding: 2px 4px;">
                    <table class="no-border-table">
                        <tr><td style="width: 80px;">PAN NO.</td><td class="bold">{{ $company['pan'] ?? '' }}</td></tr>
                        <tr><td>VENDOR<br>ID:</td><td class="bold">{{ $company['swift_or_vendor_id'] ?? '' }}</td></tr>
                    </table>
                </div>

                <div style="border-top: 1px solid #000; border-bottom: 1px solid #000; padding: 3px;" class="center-bold">Terms and Conditions</div>
                <div style="padding: 6px; font-size: 8.5px; min-height: 72px;">
                    {!! nl2br(e($company['terms_and_conditions'] ?? ($company['jurisdiction_text'] ?? ''))) !!}
                </div>
            </td>

            <td style="width: 56%; padding: 0;">
                <table class="summary-table">
                    <tr>
                        <td class="bold">Taxable Amount</td>
                        <td class="text-right bold" style="width: 34%;">{{ number_format((float) $invoice->taxable_value, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="bold">Add : CGST</td>
                        <td class="text-right bold">{{ number_format((float) $invoice->cgst_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="bold">Add : SGST</td>
                        <td class="text-right bold">{{ number_format((float) $invoice->sgst_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="bold">Add : IGST</td>
                        <td class="text-right bold">{{ number_format((float) $invoice->igst_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="bold">Total Tax</td>
                        <td class="text-right bold">{{ number_format((float) $invoice->total_tax_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="bold">OTHERS</td>
                        <td class="text-right bold">0.00</td>
                    </tr>
                    <tr>
                        <td class="bold">TOTAL AMOUNT AFTER TAX</td>
                        <td class="text-right bold" style="font-size: 11px;">₹{{ number_format((float) $invoice->total_amount, 2) }}</td>
                    </tr>
                </table>

                <div style="text-align: right; padding: 4px 6px; font-size: 8.5px; border-bottom: 1px solid #000;">(E &amp; O.E.)</div>

                <div style="text-align: center; padding: 4px 6px;">
                    <div style="font-size: 8px; font-weight: 700;">Certified that the particulars given above are true and correct.</div>
                    <div class="bold" style="font-size: 9.5px; margin-top: 2px;">For {{ strtoupper($company['company_name'] ?? '') }}</div>
                    @if($signatureDataUri)
                        <img src="{{ $signatureDataUri }}" alt="Signature" class="signature-img">
                    @else
                        <div style="height: 85px;"></div>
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
