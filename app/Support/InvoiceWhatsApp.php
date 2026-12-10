<?php

namespace App\Support;

use App\Models\Invoice;

/**
 * WhatsApp button on the admin invoice list: opens the customer's own chat
 * (wa.me) with a short message about the invoice already typed in.
 *
 * WhatsApp gives websites no way to attach a file to a chat, so the button
 * also downloads the invoice PDF for the admin to drop into the chat.
 */
class InvoiceWhatsApp
{
    /**
     * wa.me link for the invoice's customer, or null when the customer has
     * no usable phone number (the button then opens WhatsApp Web as before).
     */
    public static function link(Invoice $invoice): ?string
    {
        $number = self::number(optional($invoice->customer)->phone);
        if ($number === null) {
            return null;
        }

        $total = number_format((float) $invoice->invoicedetail->sum('totalprice'), 2, '.', ',');
        $text = 'Invoice ' . $invoice->invoiceno . "\nTotal: RM " . $total;

        return 'https://wa.me/' . $number . '?text=' . rawurlencode($text);
    }

    /**
     * Malaysian phone as written on the customer ("019-8183006",
     * "019-818 3006", "60198183006", "+6019...") -> "60198183006".
     * Only the first number is used when several are listed.
     */
    public static function number(?string $phone): ?string
    {
        $first = preg_split('/[,\/;]/', (string) $phone)[0] ?? '';
        $digits = preg_replace('/\D/', '', $first);

        if (strpos($digits, '60') === 0) {
            // already has the country code
        } elseif (strpos($digits, '0') === 0) {
            $digits = '6' . $digits;
        } elseif ($digits !== '') {
            $digits = '60' . $digits;
        }

        return strlen($digits) >= 10 && strlen($digits) <= 13 ? $digits : null;
    }
}
