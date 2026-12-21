<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Hard-delete specific OMS invoices so their numbers are freed for reuse.
 *
 * Invoice numbers in this system are NOT held in a counter — the next number is
 * read as MAX(existing sequence) + 1 for its stem (see Code::nextDocumentNumber).
 * So deleting IV2612/BR01/0010..0012 makes the highest remaining BR01 number for
 * that month 0009, and the very next invoice created for that branch/month is
 * 0010 again — no counter reset needed.
 *
 * Safety:
 *   - Dry run by default; pass --force to actually delete.
 *   - Refuses any invoice that is already synced to AutoCount (api_invoice_id set,
 *     or sync_status SYNCING/SYNCED) or carries an OMS e-Invoice record — deleting
 *     those would orphan a live AutoCount/LHDN document.
 *   - Refuses an invoice whose linked driver task has been processed (status != 0).
 *   - Children (detail lines, payments, pending tasks) are deleted; linked Sales
 *     Orders / Delivery Orders are DETACHED (invoice_id nulled) so they can be
 *     re-invoiced — they are not deleted.
 *
 * NOTE: a freed number only re-syncs cleanly if AutoCount no longer holds that
 * same number in a document's Ref field. If the number is still stamped on an
 * unrelated AutoCount document (the Ref-contamination case), the plugin guard
 * will refuse to sync until that Ref is cleared in AutoCount.
 *
 * Usage:
 *   php artisan invoices:delete-for-resync IV2612/BR01/0010 IV2612/BR01/0011 IV2612/BR01/0012
 *   php artisan invoices:delete-for-resync IV2612/BR01/0010 IV2612/BR01/0011 IV2612/BR01/0012 --force
 */
class DeleteInvoicesForResync extends Command
{
    protected $signature = 'invoices:delete-for-resync
        {invoicenos* : OMS invoice numbers to delete (e.g. IV2612/BR01/0010)}
        {--force : Actually delete; without this the command only reports what it would do}';

    protected $description = 'Hard-delete given OMS invoices (and detach their orders) so their numbers are freed for reuse';

    public function handle()
    {
        $numbers = $this->argument('invoicenos');
        $force = (bool) $this->option('force');

        if (! $force) {
            $this->warn('DRY RUN — nothing will be deleted. Re-run with --force to apply.');
        }

        $deletable = [];

        foreach ($numbers as $number) {
            $invoice = Invoice::where('invoiceno', $number)->first();

            if (! $invoice) {
                $this->error("  SKIP {$number}: not found.");
                continue;
            }

            if ($reason = $this->blockingReason($invoice)) {
                $this->error("  SKIP {$number} (OMS #{$invoice->id}): {$reason}");
                continue;
            }

            $details = DB::table('invoice_details')->where('invoice_id', $invoice->id)->count();
            $payments = DB::table('invoice_payments')->where('invoice_id', $invoice->id)->count();
            $tasks = DB::table('tasks')->where('invoice_id', $invoice->id)->count();
            $sos = DB::table('sales_orders')->where('invoice_id', $invoice->id)->count();
            $dos = DB::table('deliveryorders')->where('invoice_id', $invoice->id)->count();

            $this->line(sprintf(
                '  DELETE %s (OMS #%d): %d line(s), %d payment(s), %d task(s); detach %d SO + %d DO',
                $number, $invoice->id, $details, $payments, $tasks, $sos, $dos
            ));

            $deletable[] = $invoice;
        }

        if (empty($deletable)) {
            $this->warn('No invoices eligible for deletion.');
            return 0;
        }

        if (! $force) {
            $this->newLine();
            $this->info(count($deletable) . ' invoice(s) would be deleted. Re-run with --force to apply.');
            $this->reportNextNumbers($deletable);
            return 0;
        }

        foreach ($deletable as $invoice) {
            DB::transaction(function () use ($invoice) {
                // Detach source documents so they can be re-invoiced (not deleted).
                DB::table('sales_orders')->where('invoice_id', $invoice->id)->update(['invoice_id' => null]);
                DB::table('deliveryorders')->where('invoice_id', $invoice->id)->update(['invoice_id' => null]);

                // Children that belong solely to the invoice.
                DB::table('tasks')->where('invoice_id', $invoice->id)->delete();
                DB::table('invoice_payments')->where('invoice_id', $invoice->id)->delete();
                DB::table('invoice_details')->where('invoice_id', $invoice->id)->delete();

                DB::table('invoices')->where('id', $invoice->id)->delete();
            });

            $message = "Deleted OMS invoice #{$invoice->id} ({$invoice->invoiceno}) and detached its orders.";
            $this->info('  ' . $message);
            Log::channel('autocount')->warning('[invoices:delete-for-resync] ' . $message);
        }

        $this->newLine();
        $this->info(count($deletable) . ' invoice(s) deleted.');
        $this->reportNextNumbers($deletable);

        return 0;
    }

    /**
     * Why this invoice must not be deleted, or null when it is safe to delete.
     */
    private function blockingReason(Invoice $invoice): ?string
    {
        if (! empty($invoice->api_invoice_id)) {
            return "already synced to AutoCount (DocNo {$invoice->api_invoice_id}).";
        }

        if (in_array((int) $invoice->sync_status, [Invoice::SYNC_SYNCING, Invoice::SYNC_SYNCED], true)) {
            return 'sync_status is SYNCING/SYNCED — sync it out or reset it first.';
        }

        if (DB::table('einvoices')->where('invoice_batch_id', $invoice->id)->exists()
            || DB::table('consolidated_einvoice_invoices')->where('invoice_id', $invoice->id)->exists()) {
            return 'has an OMS e-Invoice record.';
        }

        $processedTask = DB::table('tasks')
            ->where('invoice_id', $invoice->id)
            ->where('status', '!=', 0)
            ->exists();
        if ($processedTask) {
            return 'linked driver task has been processed (task status != 0).';
        }

        return null;
    }

    /**
     * Show the next number that will be issued for each affected stem, proving
     * the sequence restarts where the deletions freed it.
     */
    private function reportNextNumbers(array $invoices): void
    {
        // Exclude the invoices being deleted so a DRY RUN (where the rows still
        // exist) previews the same next number the --force run would produce.
        $excludeIds = array_map(fn ($i) => $i->id, $invoices);

        $stems = [];
        foreach ($invoices as $invoice) {
            $pos = strrpos($invoice->invoiceno, '/');
            if ($pos !== false) {
                $stems[substr($invoice->invoiceno, 0, $pos + 1)] = true;
            }
        }

        $this->newLine();
        $this->line('Next number per affected series (after these deletions):');
        foreach (array_keys($stems) as $stem) {
            $maxSeq = DB::table('invoices')
                ->whereNotIn('id', $excludeIds)
                ->where('invoiceno', 'like', $stem . '%')
                ->where('invoiceno', 'not like', $stem . 'A%')
                ->where('invoiceno', 'REGEXP', '^' . preg_quote($stem, '/') . '[0-9]+$')
                ->selectRaw('MAX(CAST(SUBSTRING(invoiceno, ?) AS UNSIGNED)) as seq', [strlen($stem) + 1])
                ->value('seq');

            $next = $stem . sprintf('%04d', ((int) $maxSeq) + 1);
            $this->line("  {$stem}  ->  next = {$next}");
        }
    }
}
