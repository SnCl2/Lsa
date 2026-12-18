<?php

namespace App\Support;

use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class InvoiceHelper
{
    private const ONES = [
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine',
        'Ten', 'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen',
        'Seventeen', 'Eighteen', 'Nineteen',
    ];

    private const TENS = [
        '', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety',
    ];

    /**
     * Format an amount into Indian Rupee words (e.g. "INR Twenty Three Thousand Six Hundred Only").
     */
    public static function amountToWords(float $amount, string $currencyWord = 'INR'): string
    {
        $amount = round(max(0, $amount), 2);
        $rupees = (int) floor($amount);
        $paise = (int) round(($amount - $rupees) * 100);

        if ($paise === 100) {
            $rupees++;
            $paise = 0;
        }

        $rupeeWords = $rupees === 0 ? 'Zero' : self::convertIndianInteger($rupees);
        $result = trim($currencyWord) . ' ' . $rupeeWords;

        if ($paise > 0) {
            $result .= ' and ' . self::convertIndianInteger($paise) . ' Paise';
        }

        return $result . ' Only';
    }

    private static function convertIndianInteger(int $number): string
    {
        $parts = [];

        $crore = intdiv($number, 10000000);
        $number %= 10000000;
        if ($crore > 0) {
            $parts[] = self::convertTwoDigitsOrMore($crore) . ' Crore';
        }

        $lakh = intdiv($number, 100000);
        $number %= 100000;
        if ($lakh > 0) {
            $parts[] = self::convertTwoDigits($lakh) . ' Lakh';
        }

        $thousand = intdiv($number, 1000);
        $number %= 1000;
        if ($thousand > 0) {
            $parts[] = self::convertTwoDigits($thousand) . ' Thousand';
        }

        $hundred = intdiv($number, 100);
        $number %= 100;
        if ($hundred > 0) {
            $parts[] = self::ONES[$hundred] . ' Hundred';
        }

        if ($number > 0) {
            $parts[] = self::convertTwoDigits($number);
        }

        return implode(' ', $parts);
    }

    private static function convertTwoDigitsOrMore(int $number): string
    {
        if ($number >= 100) {
            return self::convertIndianInteger($number);
        }
        return self::convertTwoDigits($number);
    }

    private static function convertTwoDigits(int $number): string
    {
        if ($number < 20) {
            return self::ONES[$number];
        }
        $ten = intdiv($number, 10);
        $one = $number % 10;
        return trim(self::TENS[$ten] . ($one > 0 ? ' ' . self::ONES[$one] : ''));
    }

    /**
     * Build a base64 data URI for a stored public disk image so DomPDF renders it reliably.
     */
    public static function storageImageDataUri(?string $relativePath): ?string
    {
        if (!$relativePath) {
            return null;
        }
        $fullPath = storage_path('app/public/' . ltrim($relativePath, '/\\'));
        if (!is_file($fullPath)) {
            return null;
        }
        $mime = mime_content_type($fullPath) ?: 'image/png';
        $data = file_get_contents($fullPath);
        if ($data === false) {
            return null;
        }
        return 'data:' . $mime . ';base64,' . base64_encode($data);
    }

    /**
     * Generate a UPI payment QR data URI (SVG) for DomPDF.
     */
    public static function generateUpiQrDataUri(string $upiId, string $payeeName, float $amount, string $invoiceNumber): ?string
    {
        $upiId = trim($upiId);
        if ($upiId === '') {
            return null;
        }

        $uri = 'upi://pay?' . http_build_query([
            'pa' => $upiId,
            'pn' => $payeeName ?: 'KKDA',
            'am' => number_format($amount, 2, '.', ''),
            'cu' => 'INR',
            'tn' => 'Invoice ' . $invoiceNumber,
        ]);

        $options = new QROptions([
            'outputInterface' => extension_loaded('gd') ? QRGdImagePNG::class : QRMarkupSVG::class,
            'outputBase64' => true,
            'scale' => 5,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
        ]);

        return (new QRCode($options))->render($uri);
    }

    /**
     * Strip a leading particulars prefix (and optional "FOR") so the heading
     * is never repeated on every line item in an invoice.
     */
    public static function stripParticularsPrefix(?string $particulars, ?string $prefix): string
    {
        $text = trim((string) $particulars);
        $prefix = trim((string) $prefix);

        if ($text === '' || $prefix === '') {
            return $text;
        }

        if (stripos($text, $prefix) === 0) {
            $rest = ltrim(substr($text, strlen($prefix)));
            if (preg_match('/^FOR\b[\s:\-]*/i', $rest, $m)) {
                $rest = ltrim(substr($rest, strlen($m[0])));
            }
            if ($rest !== '') {
                return $rest;
            }
        }

        return $text;
    }

    /**
     * Resolve the display heading for an invoice line item.
     * Non-work items (e.g. Docket Charges) return null unless explicitly given a heading.
     */
    public static function resolveItemHeading($item, string $fallbackHeading): ?string
    {
        if ($item->work_id === null && empty($item->particulars_heading)) {
            return null;
        }

        $heading = trim((string) ($item->particulars_heading ?: $fallbackHeading));

        return $heading !== '' ? $heading : 'VALUATION FEES';
    }
}
