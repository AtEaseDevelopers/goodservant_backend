<?php

namespace App\Support;

use App\Models\Invoice;

/**
 * WhatsApp button on the admin invoice list: opens the customer's own chat
 * (wa.me) with a message holding a link to the invoice PDF, so the customer
 * opens the invoice from the link. Only shown when the customer has a phone.
 *
 * The link (/inv/{id}-{key}) needs no login. The key is an HMAC of the id with
 * the app key, so links cannot be guessed or walked from one invoice to the
 * next.
 */
class InvoiceWhatsApp
{
    /**
     * wa.me link for the invoice's customer, or null when the customer has
     * no usable phone number (the button is then hidden).
     */
    public static function link(Invoice $invoice): ?string
    {
        $number = self::number(optional($invoice->customer)->phone);
        if ($number === null) {
            return null;
        }

        $total = number_format((float) $invoice->invoicedetail->sum('totalprice'), 2, '.', ',');
        $lines = [];
        $company = trim((string) optional($invoice->customer)->company);
        $lines[] = $company !== '' ? 'Dear ' . $company . ',' : 'Dear customer,';
        $lines[] = '';
        $lines[] = 'Here is your invoice ' . $invoice->invoiceno . ', total RM ' . $total . '.';
        $lines[] = 'View / download the invoice:';
        $lines[] = self::publicUrl($invoice->id);
        $lines[] = '';
        $lines[] = 'Thank you.';

        return 'https://wa.me/' . $number . '?text=' . rawurlencode(implode("\n", $lines));
    }

    /** Public PDF link for the invoice (no login needed). */
    public static function publicUrl($invoiceId): string
    {
        return route('invoice.public', ['key' => $invoiceId . '-' . self::key($invoiceId)]);
    }

    /** Invoice id from a public link key, or null when the key is not valid. */
    public static function idFromKey(string $key): ?int
    {
        if (!preg_match('/^(\d+)-([a-f0-9]{20})$/', $key, $m)) {
            return null;
        }

        return hash_equals(self::key($m[1]), $m[2]) ? (int) $m[1] : null;
    }

    private static function key($invoiceId): string
    {
        return substr(hash_hmac('sha256', 'invoice-pdf:' . $invoiceId, (string) config('app.key')), 0, 20);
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
