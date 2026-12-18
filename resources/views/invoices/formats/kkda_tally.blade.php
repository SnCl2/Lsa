<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Tax Invoice - {{ $invoice->invoice_number }}</title>
    <style>
        @page { margin: 12mm 11mm; }
        * { box-sizing: border-box; }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5px;
            color: #000000;
            margin: 0;
            padding: 0;
            line-height: 1.32;
        }
        .top-title-bar { width: 100%; border-collapse: collapse; margin-bottom: 3px; }
        .top-title-bar td { border: none; padding: 0; vertical-align: bottom; }
        .invoice-heading { font-size: 12px; font-weight: 700; text-align: center; }
        .recipient-copy { font-size: 9px; font-style: italic; text-align: right; }
        .outer-box { width: 100%; border: 1px solid #000000; border-collapse: collapse; }
        .outer-box > tbody > tr > td { border: 1px solid #000000; padding: 0; vertical-align: top; }
        .header-split { width: 100%; border-collapse: collapse; }
        .header-left { width: 50%; border-right: 1px solid #000000; padding: 5px 6px; vertical-align: top; }
        .header-right { width: 50%; padding: 0; vertical-align: top; }
        .supplier-wrap { width: 100%; border-collapse: collapse; }
        .supplier-wrap td { border: none; padding: 0; vertical-align: top; }
        .supplier-logo-cell { width: 74px; padding-right: 6px !important; }
        .supplier-logo { max-width: 68px; max-height: 60px; display: block; }
        .company-name { font-size: 10.5px; font-weight: 700; text-transform: uppercase; }
        .meta-grid { width: 100%; border-collapse: collapse; }
        .meta-grid td { width: 50%; border-bottom: 1px solid #000000; border-right: 1px solid #000000; padding: 4px 6px; vertical-align: top; height: 33px; }
        .meta-grid td:last-child { border-right: none; }
        .meta-grid tr:last-child td { border-bottom: none; }
        .meta-label { font-size: 8.5px; color: #111111; display: block; }
        .meta-value { font-size: 9.5px; font-weight: 700; display: block; margin-top: 2px; }
        .buyer-box { padding: 5px 6px; }
        .buyer-label { font-size: 8.5px; margin-bottom: 2px; }
        .buyer-name { font-size: 10px; font-weight: 700; }
        .items-table { width: 100%; border-collapse: collapse; }
        .items-table th, .items-table td { border-right: 1px solid #000000; padding: 4px 5px; vertical-align: top; }
        .items-table th:last-child, .items-table td:last-child { border-right: none; }
        .items-table thead th { border-bottom: 1px solid #000000; font-weight: 400; font-size: 9px; text-align: center; }
        .items-table .item-row td { padding-top: 5px; padding-bottom: 4px; }
        .items-table .tax-line-row td { padding-top: 2px; padding-bottom: 2px; font-weight: 700; }
        .items-table .total-row td { border-top: 1px solid #000000; padding: 5px; font-weight: 700; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .bold { font-weight: 700; }
        .italic { font-style: italic; }
        .words-bar { width: 100%; border-collapse: collapse; }
        .words-bar td { border: none; padding: 4px 6px; vertical-align: top; }
        .tax-summary-wrap { width: 100%; border-collapse: collapse; }
        .tax-summary-wrap > tbody > tr > td { border: none; padding: 4px 6px; vertical-align: top; }
        .qr-cell { width: 112px; text-align: center; vertical-align: middle !important; }
        .qr-img { width: 86px; height: 86px; display: block; margin: 0 auto 2px auto; }
        .tax-table { width: 100%; border-collapse: collapse; }
        .tax-table th, .tax-table td { border: 1px solid #000000; padding: 3px 5px; font-size: 8.8px; }
        .tax-table th { font-weight: 400; text-align: center; }
        .footer-split { width: 100%; border-collapse: collapse; }
        .footer-split td { border: none; padding: 4px 6px; vertical-align: top; }
        .bank-table { width: 100%; border-collapse: collapse; }
        .bank-table td { border: none; padding: 1px 2px; font-size: 9px; vertical-align: top; }
        .signatory-box { border-top: 1px solid #000000; border-left: 1px solid #000000; padding: 4px 6px; text-align: right; min-height: 68px; width: 60%; margin-left: auto; }
        .signature-img { max-height: 44px; max-width: 130px; display: block; margin: 3px 0 3px auto; }
        .bottom-note { text-align: center; margin-top: 5px; font-size: 9px; }
    </style>
</head>
<body>
    @php
        $isIgst = (float) $invoice->igst_amount > 0;
        $itemCount = $invoice->items->count();
        $particularsHeading = trim((string) ($company['default_particulars_prefix'] ?? 'VALUATION FEES'));
        if ($particularsHeading === '') {
            $particularsHeading = 'VALUATION FEES';
        }
        $headingCount = $invoice->items->map(fn ($it) => \App\Support\InvoiceHelper::resolveItemHeading($it, $particularsHeading))->filter()->unique()->count();
        $spacerHeight = max(25, 130 - (($itemCount + max(1, $headingCount)) * 20));
    @endphp

    <table class="top-title-bar">
        <tr>
            <td style="width: 28%;"></td>
            <td style="width: 44%;" class="invoice-heading">Tax Invoice</td>
            <td style="width: 28%;" class="recipient-copy">(ORIGINAL FOR RECIPIENT)</td>
        </tr>
    </table>

    <table class="outer-box">
        <tr>
            <td>
                <table class="header-split">
                    <tr>
                        <td class="header-left">
                            <table class="supplier-wrap">
                                <tr>
                                    @if($logoDataUri)
                                        <td class="supplier-logo-cell">
                                            <img src="{{ $logoDataUri }}" alt="Logo" class="supplier-logo">
                                        </td>
                                    @endif
                                    <td>
                                        <div class="company-name">{{ $company['company_name'] ?? '' }}</div>
                                        @if(!empty($company['address_line']))
                                            <div>{!! nl2br(e($company['address_line'])) !!}</div>
                                        @endif
                                        @if(!empty($company['gstin']))
                                            <div>GSTIN/UIN: {{ $company['gstin'] }}</div>
                                        @endif
                                        @if(!empty($company['state_name']) || !empty($company['state_code']))
                                            <div>State Name : {{ $company['state_name'] ?? '' }}@if(!empty($company['state_code'])), Code : {{ $company['state_code'] }}@endif</div>
                                        @endif
                                        @if(!empty($company['contact_numbers']))
                                            <div>Contact : {{ $company['contact_numbers'] }}</div>
                                        @endif
                                        @if(!empty($company['emails']))
                                            <div>E-Mail : {{ $company['emails'] }}</div>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </td>
                        <td class="header-right">
                            <table class="meta-grid">
                                <tr>
                                    <td>
                                        <span class="meta-label">Invoice No.</span>
                                        <span class="meta-value">{{ $invoice->invoice_number }}</span>
                                    </td>
                                    <td>
                                        <span class="meta-label">Dated</span>
                                        <span class="meta-value">{{ $invoice->invoice_date->format('d-M-y') }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <span class="meta-label">Reference No. &amp; Date.</span>
                                        <span class="meta-value">{{ $invoice->reference_no_date ?: '' }}</span>
                                    </td>
                                    <td>
                                        <span class="meta-label">Other References</span>
                                        <span class="meta-value">{{ $invoice->other_references ?: '' }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td>
                                        <span class="meta-label">Buyer's Order No.</span>
                                        <span class="meta-value">{{ $invoice->buyers_order_no ?: '' }}</span>
                                    </td>
                                    <td>
                                        <span class="meta-label">Dated</span>
                                        <span class="meta-value">{{ $invoice->buyers_order_date ? $invoice->buyers_order_date->format('d-M-y') : '' }}</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td class="buyer-box">
                <div class="buyer-label">Buyer (Bill to)</div>
                <div class="buyer-name">{{ $invoice->buyer_name }}</div>
                @if(!empty($invoice->buyer_address))
                    <div>{!! nl2br(e($invoice->buyer_address)) !!}</div>
                @endif
                @if(!empty($invoice->buyer_gstin))
                    <div><span style="display:inline-block; width: 88px;">GSTIN/UIN</span>: {{ $invoice->buyer_gstin }}</div>
                @endif
                @if(!empty($invoice->buyer_pan))
                    <div><span style="display:inline-block; width: 88px;">PAN/IT No</span>: {{ $invoice->buyer_pan }}</div>
                @endif
                @if(!empty($invoice->buyer_state_name) || !empty($invoice->buyer_state_code))
                    <div><span style="display:inline-block; width: 88px;">State Name</span>: {{ $invoice->buyer_state_name ?? '' }}@if(!empty($invoice->buyer_state_code)), Code : {{ $invoice->buyer_state_code }}@endif</div>
                @endif
            </td>
        </tr>

        <tr>
            <td>
                <table class="items-table">
                    <thead>
                        <tr>
                            <th style="width: 5%;">Sl<br>No.</th>
                            <th style="width: 39%;">Particulars</th>
                            <th style="width: 10%;">HSN/SAC</th>
                            <th style="width: 8%;">GST<br>Rate</th>
                            <th style="width: 8%;">Quantity</th>
                            <th style="width: 9%;">Rate</th>
                            <th style="width: 5%;">per</th>
                            <th style="width: 16%;">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $lastHeading = null;
                            $lastHsn = null;
                            $lastGst = null;
                        @endphp
                        @foreach($invoice->items as $item)
                            @php
                                $itemHeading = \App\Support\InvoiceHelper::resolveItemHeading($item, $particularsHeading);
                                $cleanBody = \App\Support\InvoiceHelper::stripParticularsPrefix($item->particulars, $itemHeading ?: $particularsHeading);
                                $itemHsn = (string) ($item->hsn_sac ?? '');
                                $itemGst = rtrim(rtrim(number_format((float) $item->gst_rate, 2, '.', ''), '0'), '.') . ' %';
                            @endphp
                            @if($itemHeading !== null && $itemHeading !== $lastHeading)
                                @php
                                    $lastHeading = $itemHeading;
                                    $lastHsn = $itemHsn;
                                    $lastGst = $itemGst;
                                @endphp
                                <tr>
                                    <td></td>
                                    <td style="padding-top: 5px; padding-bottom: 2px;">
                                        <div class="bold">{{ $itemHeading }}</div>
                                        <div class="italic">FOR</div>
                                    </td>
                                    <td class="text-center" style="padding-top: 5px; vertical-align: top;">{{ $itemHsn }}</td>
                                    <td class="text-center" style="padding-top: 5px; vertical-align: top;">{{ $itemGst }}</td>
                                    <td></td><td></td><td></td><td></td>
                                </tr>
                            @endif
                            <tr class="item-row">
                                <td class="text-center">{{ $item->sl_no }}</td>
                                <td>
                                    @if($itemHeading !== null)
                                        <div class="italic">{!! nl2br(e($cleanBody)) !!}</div>
                                    @else
                                        <div>{!! nl2br(e($cleanBody)) !!}</div>
                                    @endif
                                </td>
                                <td class="text-center">{{ ($itemHeading === null || $itemHsn !== $lastHsn) ? $itemHsn : '' }}</td>
                                <td class="text-center">{{ $itemHeading === null ? ((float) $item->gst_rate > 0 ? $itemGst : '') : ($itemGst !== $lastGst ? $itemGst : '') }}</td>
                                <td class="text-right">{{ $item->quantity }}</td>
                                <td class="text-right">{{ $item->rate !== null ? number_format((float) $item->rate, 2) : '' }}</td>
                                <td class="text-center">{{ $item->per }}</td>
                                <td class="text-right bold">{{ number_format((float) $item->taxable_amount, 2) }}</td>
                            </tr>
                        @endforeach

                        <tr>
                            <td style="height: {{ $spacerHeight }}px;"></td>
                            <td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                        </tr>

                        @if($isIgst)
                            <tr class="tax-line-row">
                                <td></td>
                                <td class="text-right">IGST</td>
                                <td></td><td></td><td></td><td></td><td></td>
                                <td class="text-right">{{ number_format((float) $invoice->igst_amount, 2) }}</td>
                            </tr>
                        @else
                            <tr class="tax-line-row">
                                <td></td>
                                <td class="text-right">CGST</td>
                                <td></td><td></td><td></td><td></td><td></td>
                                <td class="text-right">{{ number_format((float) $invoice->cgst_amount, 2) }}</td>
                            </tr>
                            <tr class="tax-line-row">
                                <td></td>
                                <td class="text-right">SGST</td>
                                <td></td><td></td><td></td><td></td><td></td>
                                <td class="text-right">{{ number_format((float) $invoice->sgst_amount, 2) }}</td>
                            </tr>
                        @endif

                        <tr class="total-row">
                            <td></td>
                            <td class="text-right">Total</td>
                            <td></td><td></td><td></td><td></td><td></td>
                            <td class="text-right" style="font-size: 10.5px;">₹ {{ number_format((float) $invoice->total_amount, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </td>
        </tr>

        <tr>
            <td>
                <table class="words-bar">
                    <tr>
                        <td>
                            <div style="font-size: 8.5px;">Amount Chargeable (in words)</div>
                            <div class="bold" style="font-size: 10px;">{{ $amountInWords }}</div>
                        </td>
                        <td class="text-right italic" style="width: 15%; font-size: 8.5px;">E. &amp; O.E</td>
                    </tr>
                </table>

                <table class="tax-summary-wrap">
                    <tr>
                        <td class="qr-cell">
                            @if($qrDataUri)
                                <img src="{{ $qrDataUri }}" alt="Scan to pay" class="qr-img">
                                <div style="font-size: 8.5px;">Scan to pay</div>
                            @endif
                        </td>
                        <td>
                            @if($isIgst)
                                <table class="tax-table">
                                    <thead>
                                        <tr>
                                            <th rowspan="2">Taxable<br>Value</th>
                                            <th colspan="2">IGST</th>
                                            <th rowspan="2">Total<br>Tax Amount</th>
                                        </tr>
                                        <tr><th>Rate</th><th>Amount</th></tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="text-right">{{ number_format((float) $invoice->taxable_value, 2) }}</td>
                                            <td class="text-right">{{ rtrim(rtrim(number_format((float) $invoice->igst_rate, 2, '.', ''), '0'), '.') }}%</td>
                                            <td class="text-right">{{ number_format((float) $invoice->igst_amount, 2) }}</td>
                                            <td class="text-right">{{ number_format((float) $invoice->total_tax_amount, 2) }}</td>
                                        </tr>
                                        <tr class="bold">
                                            <td>
                                                <table style="width: 100%; border-collapse: collapse;">
                                                    <tr>
                                                        <td style="border: none; padding: 0; text-align: left;">Total:</td>
                                                        <td style="border: none; padding: 0; text-align: right;">{{ number_format((float) $invoice->taxable_value, 2) }}</td>
                                                    </tr>
                                                </table>
                                            </td>
                                            <td></td>
                                            <td class="text-right">{{ number_format((float) $invoice->igst_amount, 2) }}</td>
                                            <td class="text-right">{{ number_format((float) $invoice->total_tax_amount, 2) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            @else
                                <table class="tax-table">
                                    <thead>
                                        <tr>
                                            <th rowspan="2" style="width: 28%;">Taxable<br>Value</th>
                                            <th colspan="2">CGST</th>
                                            <th colspan="2">SGST/UTGST</th>
                                            <th rowspan="2" style="width: 18%;">Total<br>Tax Amount</th>
                                        </tr>
                                        <tr><th>Rate</th><th>Amount</th><th>Rate</th><th>Amount</th></tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="text-right">{{ number_format((float) $invoice->taxable_value, 2) }}</td>
                                            <td class="text-right">{{ rtrim(rtrim(number_format((float) $invoice->cgst_rate, 2, '.', ''), '0'), '.') }}%</td>
                                            <td class="text-right">{{ number_format((float) $invoice->cgst_amount, 2) }}</td>
                                            <td class="text-right">{{ rtrim(rtrim(number_format((float) $invoice->sgst_rate, 2, '.', ''), '0'), '.') }}%</td>
                                            <td class="text-right">{{ number_format((float) $invoice->sgst_amount, 2) }}</td>
                                            <td class="text-right">{{ number_format((float) $invoice->total_tax_amount, 2) }}</td>
                                        </tr>
                                        <tr class="bold">
                                            <td>
                                                <table style="width: 100%; border-collapse: collapse;">
                                                    <tr>
                                                        <td style="border: none; padding: 0; text-align: left;">Total:</td>
                                                        <td style="border: none; padding: 0; text-align: right;">{{ number_format((float) $invoice->taxable_value, 2) }}</td>
                                                    </tr>
                                                </table>
                                            </td>
                                            <td></td>
                                            <td class="text-right">{{ number_format((float) $invoice->cgst_amount, 2) }}</td>
                                            <td></td>
                                            <td class="text-right">{{ number_format((float) $invoice->sgst_amount, 2) }}</td>
                                            <td class="text-right">{{ number_format((float) $invoice->total_tax_amount, 2) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            @endif
                        </td>
                    </tr>
                </table>

                <div style="padding: 4px 6px;">
                    Tax Amount (in words) : &nbsp; <span class="bold">{{ $taxInWords }}</span>
                </div>

                <table class="footer-split">
                    <tr>
                        <td style="width: 45%; vertical-align: bottom; padding-bottom: 8px;">
                            @if(!empty($company['pan']))
                                <div>
                                    <span style="display:inline-block; width: 120px;">Company's PAN</span>
                                    : <span class="bold">{{ $company['pan'] }}</span>
                                </div>
                            @endif
                        </td>
                        <td style="width: 55%; padding: 0;">
                            <div style="padding: 2px 6px 4px 6px;">
                                <div>Company's Bank Details</div>
                                <table class="bank-table">
                                    <tr><td style="width: 112px;">A/c Holder's Name</td><td>: <span class="bold">{{ $company['bank_account_holder'] ?? '' }}</span></td></tr>
                                    <tr><td>Bank Name</td><td>: <span class="bold">{{ $company['bank_name'] ?? '' }}</span></td></tr>
                                    <tr><td>A/c No.</td><td>: <span class="bold">{{ $company['bank_account_number'] ?? '' }}</span></td></tr>
                                    <tr><td>Branch &amp; IFS Code</td><td>: <span class="bold">{{ $company['bank_branch_ifsc'] ?? '' }}</span></td></tr>
                                    <tr><td>SWIFT Code</td><td>: <span class="bold">{{ $company['swift_or_vendor_id'] ?? '' }}</span></td></tr>
                                </table>
                            </div>
                            <div class="signatory-box">
                                <div class="bold" style="font-size: 9px;">for {{ strtoupper($company['company_name'] ?? '') }}</div>
                                @if($signatureDataUri)
                                    <img src="{{ $signatureDataUri }}" alt="Authorised Signatory" class="signature-img">
                                @else
                                    <div style="height: 36px;"></div>
                                @endif
                                <div style="font-size: 9px;">Authorised Signatory</div>
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if(!empty($company['jurisdiction_text']))
        <div class="bottom-note">{{ $company['jurisdiction_text'] }}</div>
    @endif
    @if(!empty($company['footer_note']))
        <div class="bottom-note" style="margin-top: 2px;">{{ $company['footer_note'] }}</div>
    @endif
</body>
</html>
