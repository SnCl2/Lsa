<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Valuer;
use App\Support\InvoiceHelper;
use Barryvdh\DomPDF\Facade\Pdf;

class InvoiceController extends Controller
{
    public function downloadPdf(Invoice $invoice)
    {
        $user = auth()->user();
        if (
            !$user->roles->contains('name', 'Super Admin') &&
            !$user->roles->contains('name', 'KKDA Admin') &&
            !$user->roles->contains('name', 'Accountant')
        ) {
            abort(403, 'Unauthorized.');
        }

        $invoice->load('items.work', 'valuer');
        $valuer = $invoice->valuer ?: Valuer::findByCodeOrFirst($invoice->valuer_code);
        $snapshot = $invoice->company_snapshot ?: [];
        $companyData = array_merge($valuer->toArray(), $snapshot);

        $format = $invoice->invoice_format ?: ($valuer->invoice_format ?: Valuer::FORMAT_KKDA_TALLY);
        $pdf = self::buildPdf($invoice, $companyData, $format, $valuer);

        $safeFilename = preg_replace('/[^A-Za-z0-9\-_]+/', '_', $invoice->invoice_number) . '.pdf';

        return $pdf->stream($safeFilename);
    }

    public static function buildPdf(Invoice $invoice, array $companyData, string $format, ?Valuer $valuer = null)
    {
        if (!array_key_exists($format, Valuer::FORMATS)) {
            $format = Valuer::FORMAT_KKDA_TALLY;
        }

        $logoDataUri = InvoiceHelper::storageImageDataUri($companyData['logo_path'] ?? null);
        $signatureDataUri = InvoiceHelper::storageImageDataUri($companyData['signature_path'] ?? null);
        $qrDataUri = InvoiceHelper::storageImageDataUri($companyData['qr_image_path'] ?? null);

        $usesQr = in_array($format, [Valuer::FORMAT_KKDA_TALLY, Valuer::FORMAT_KKDA_DETAILED], true);
        if (!$qrDataUri && $usesQr) {
            $upiId = $companyData['upi_id'] ?? '';
            $upiName = $companyData['upi_payee_name'] ?? ($companyData['company_name'] ?? '');
            if (trim((string) $upiId) !== '') {
                $qrDataUri = InvoiceHelper::generateUpiQrDataUri(
                    (string) $upiId,
                    (string) $upiName,
                    (float) $invoice->total_amount,
                    $invoice->invoice_number
                );
            }
        }

        if ($format === Valuer::FORMAT_NABENDU_NON_GST) {
            $amountInWords = strtoupper(InvoiceHelper::amountToWords((float) $invoice->total_amount, 'Rupees'));
            $taxInWords = strtoupper(InvoiceHelper::amountToWords((float) $invoice->total_tax_amount, 'Rupees'));
        } elseif ($format === Valuer::FORMAT_ARUN_GST_TABLE) {
            $amountInWords = InvoiceHelper::amountToWords((float) $invoice->total_amount, 'Rupees');
            $taxInWords = InvoiceHelper::amountToWords((float) $invoice->total_tax_amount, 'Rupees');
        } else {
            $amountInWords = InvoiceHelper::amountToWords((float) $invoice->total_amount, 'INR');
            $taxInWords = InvoiceHelper::amountToWords((float) $invoice->total_tax_amount, 'INR');
        }

        return Pdf::loadView('invoices.formats.' . $format, [
            'invoice' => $invoice,
            'valuer' => $valuer,
            'company' => $companyData,
            'logoDataUri' => $logoDataUri,
            'signatureDataUri' => $signatureDataUri,
            'qrDataUri' => $qrDataUri,
            'amountInWords' => $amountInWords,
            'taxInWords' => $taxInWords,
        ])->setPaper('a4', 'portrait');
    }
}
