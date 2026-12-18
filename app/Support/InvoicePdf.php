<?php

namespace App\Support;

use App\Models\Invoice;
use App\Support\InvoiceDiscount;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;
use Illuminate\Support\Facades\DB;

/**
 * Builds an invoice PDF with the correct layout for how the invoice was made,
 * shared by the admin panel and the driver mobile API so both always render
 * the same document:
 *  - converted from Delivery Order(s) -> full A4 business invoice
 *    (invoices.print_converted) referencing the source D/O numbers;
 *  - created directly or converted from a Sales Order -> narrow receipt
 *    (invoices.print).
 */
class InvoicePdf
{
    public static function render($invoiceId)
    {
        $invoice = Invoice::where('id', $invoiceId)
            ->with('customer')
            ->with('driver')
            ->with('invoicedetail.product')
            ->with('invoicedetail.deliveryorder')
            ->with('invoicepayment')
            ->first();

        if (empty($invoice)) {
            return null;
        }

        try {
            $credit = DB::select('call ice_spGetCustomerCreditByDate("'.$invoice->updated_at.'",'.$invoice->customer_id.');');
            $invoice->newcredit = $credit ? round($credit[0]->credit, 2) : 0;
        } catch (Exception $ex) {
            $invoice->newcredit = 0;
        }

        $invoice->customer->groupcompany = DB::table('companies')
            ->where('companies.group_id', explode(',', $invoice->customer->group)[0])
            ->select('companies.*')
            ->first() ?? null;

        $isConvertedFromDo = $invoice->invoicedetail->whereNotNull('deliveryorder_id')->isNotEmpty();
        $options = ['isPhpEnabled' => true, 'isRemoteEnabled' => true];

        if ($isConvertedFromDo) {
            // "Our D/O No." only makes sense when every line traces back to the
            // same source Delivery Order - a combined invoice spans several DOs,
            // so it's left blank instead.
            $sourceDoNumbers = $invoice->invoicedetail->pluck('deliveryorder.dono')->filter()->unique();
            $sourceDoNo = $sourceDoNumbers->count() === 1 ? $sourceDoNumbers->first() : null;

            $pageUsableHeightPt = 565;
            $tableHeaderHeightPt = 20;
            $rowHeightPt = 16;
            $footerHeightPt = 140;
            $discountProductId = InvoiceDiscount::productId();
            $doRowCount = $invoice->invoicedetail
                ->filter(function ($line) use ($discountProductId) {
                    return (int) ($line->product_id ?? 0) !== (int) $discountProductId;
                })
                // one printed line per product and price (added up across DOs)
                ->map(function ($line) {
                    return (int) $line->product_id . '|' . (float) $line->price;
                })
                ->unique()
                ->count();
            $contentHeightPt = $tableHeaderHeightPt + ($doRowCount * $rowHeightPt) + $footerHeightPt;
            $totalPages = max(1, (int) ceil($contentHeightPt / $pageUsableHeightPt));

            // Combined invoice (2+ DOs): a DO Summary List on its own page(s)
            // at the end, so the customer can see the products of each DO.
            $doSummary = self::doSummary($invoice, $discountProductId);
            if ($doSummary !== null) {
                $chunks = count($doSummary['productChunks']);
                $summaryHeightPt = 30 + $chunks * (40 + (count($doSummary['rows']) + 1) * 18 + 14);
                $totalPages += max(1, (int) ceil($summaryHeightPt / $pageUsableHeightPt));
            }

            return Pdf::loadView('invoices.print_converted', [
                'invoice' => $invoice,
                'sourceDoNo' => $sourceDoNo,
                'totalPages' => $totalPages,
                'doSummary' => $doSummary,
            ])->setPaper('a4', 'portrait')->setOptions($options, true);
        }

        $height = (count($invoice['invoicedetail']) * 48) + 400;
        if (!empty($invoice['remark'])) {
            // Room for the "Remark : ..." line at the bottom of the receipt.
            $height += 40;
        }
        if ($invoice->invoicepayment->where('type', 1)->whereNotNull('cash_received')->isNotEmpty()) {
            // Room for the "Cash Received" + "Change" rows on cash sales.
            $height += 50;
        }

        return ReceiptPdf::fit(function ($pageHeight) use ($invoice, $options) {
            return Pdf::loadView('invoices.print', ['invoice' => $invoice])
                ->setPaper([0, 0, 300, $pageHeight], 'portrait')
                ->setOptions($options, true);
        }, $height);
    }
    /** Products per summary table; more products continue in another table. */
    const DO_SUMMARY_COLUMNS = 7;

    /**
     * DO Summary List for an invoice combined from 2+ Delivery Orders: one row
     * per DO (date, D/O no.), one column per product, cells = quantity, and a
     * total row. Null for invoices made from a single DO.
     */
    public static function doSummary(Invoice $invoice, $discountProductId): ?array
    {
        $lines = $invoice->invoicedetail->filter(function ($line) use ($discountProductId) {
            return $line->deliveryorder_id && (int) $line->product_id !== (int) $discountProductId;
        });
        if ($lines->pluck('deliveryorder_id')->unique()->count() < 2) {
            return null;
        }

        $products = [];
        $rows = [];
        $totals = [];
        foreach ($lines as $line) {
            $pid = (int) $line->product_id;
            if (!isset($products[$pid])) {
                $products[$pid] = [
                    'name' => optional($line->product)->name ?? '-',
                    'sequence' => (int) (optional($line->product)->sequence ?? 0),
                ];
            }
            $doId = (int) $line->deliveryorder_id;
            if (!isset($rows[$doId])) {
                $rawDate = optional($line->deliveryorder)->getRawOriginal('date');
                $rows[$doId] = [
                    'sort' => ($rawDate ?: '9999') . '|' . (optional($line->deliveryorder)->dono ?? ''),
                    'date' => $rawDate ? date('d/m/Y', strtotime($rawDate)) : '-',
                    'dono' => optional($line->deliveryorder)->dono ?? '-',
                    'qty' => [],
                ];
            }
            $rows[$doId]['qty'][$pid] = ($rows[$doId]['qty'][$pid] ?? 0) + (float) $line->quantity;
            $totals[$pid] = ($totals[$pid] ?? 0) + (float) $line->quantity;
        }

        uasort($products, function ($a, $b) {
            return [$a['sequence'], $a['name']] <=> [$b['sequence'], $b['name']];
        });
        usort($rows, function ($a, $b) {
            return strcmp($a['sort'], $b['sort']);
        });

        return [
            'productChunks' => array_chunk(array_map(function ($p) {
                return $p['name'];
            }, $products), self::DO_SUMMARY_COLUMNS, true),
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /**
     * DO Summary List for a set of delivery orders (the weekly / monthly
     * report): same shape as doSummary() - one row per DO, one column per
     * product, totals - but works from any DOs, not only an invoice's.
     */
    public static function doSummaryForOrders($orders): ?array
    {
        $products = [];
        $rows = [];
        $totals = [];
        foreach ($orders as $order) {
            $rawDate = $order->getRawOriginal('date');
            $row = [
                'sort' => ($rawDate ?: '9999') . '|' . ($order->dono ?? ''),
                'date' => $rawDate ? date('d/m/Y', strtotime($rawDate)) : '-',
                'dono' => $order->dono ?? ('DO #' . $order->id),
                'qty' => [],
            ];
            foreach ($order->deliveryorderdetail as $line) {
                if (InvoiceDiscount::isDiscountProduct($line->product_id)) {
                    continue;
                }
                $pid = (int) $line->product_id;
                if (!isset($products[$pid])) {
                    $products[$pid] = [
                        'name' => optional($line->product)->name ?? '-',
                        'sequence' => (int) (optional($line->product)->sequence ?? 0),
                    ];
                }
                $row['qty'][$pid] = ($row['qty'][$pid] ?? 0) + (float) $line->quantity;
                $totals[$pid] = ($totals[$pid] ?? 0) + (float) $line->quantity;
            }
            $rows[] = $row;
        }
        if (empty($rows)) {
            return null;
        }

        uasort($products, function ($a, $b) {
            return [$a['sequence'], $a['name']] <=> [$b['sequence'], $b['name']];
        });
        usort($rows, function ($a, $b) {
            return strcmp($a['sort'], $b['sort']);
        });

        return [
            'productChunks' => array_chunk(array_map(function ($p) {
                return $p['name'];
            }, $products), self::DO_SUMMARY_COLUMNS, true),
            'rows' => $rows,
            'totals' => $totals,
        ];
    }
}
