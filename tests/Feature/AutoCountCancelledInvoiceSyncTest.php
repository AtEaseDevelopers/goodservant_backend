<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * A cancelled (status = STATUS_VOIDED) invoice must never reach AutoCount.
 *
 * Two guards, tested here:
 *   1. AutoCountController::pendingInvoices never CLAIMS a voided invoice, even
 *      if it still carries sync_status = PENDING (or is stuck in SYNCING) from
 *      before it was cancelled. It is not returned in the payload and is not
 *      transitioned to SYNCING.
 *   2. InvoiceController::massupdatestatus, when cancelling, pulls the invoice
 *      OUT of the sync queue (sync_status -> NONE) so no phantom pending row is
 *      left behind. A non-cancel status change leaves sync_status untouched.
 *
 * Uses DatabaseTransactions (not RefreshDatabase): the suite runs against the
 * configured dev DB (`snoodle`) and every change is rolled back, never rebuilt
 * (see snoodle-web CLAUDE.md). Field set mirrors AutoCountCashSalePayloadTest /
 * InvoiceMarkPendingSyncTest, which insert cleanly against this schema.
 */
class AutoCountCancelledInvoiceSyncTest extends TestCase
{
    use DatabaseTransactions;

    private function makeCustomer(): Customer
    {
        return Customer::create([
            'code' => 'CANCUST-' . uniqid(),
            'company' => 'AC Cancel Test Customer',
            'paymentterm' => 0,
            'status' => 1,
            'auto_sync_autocount' => false,
        ]);
    }

    private function makeInvoice(Customer $customer, int $status, int $syncStatus): Invoice
    {
        return Invoice::create([
            'invoiceno' => 'CAN-' . strtoupper(uniqid()),
            'date' => now()->toDateString(),
            'customer_id' => $customer->id,
            'paymentterm' => 0,
            'status' => $status,
            'sync_status' => $syncStatus,
        ]);
    }

    private function pullPending(): \Illuminate\Testing\TestResponse
    {
        return $this->withHeader('X-AutoCount-Token', config('services.autocount.token'))
            ->postJson('/api/v1/autocount/invoices/pending', []);
    }

    private function actingAsInvoiceUser(): User
    {
        $permission = Permission::firstOrCreate([
            'name' => 'invoice',
            'guard_name' => 'web',
        ]);

        $user = User::create([
            'name' => 'Cancel Tester',
            'email' => 'cancel-tester-' . uniqid() . '@example.test',
            'password' => bcrypt('secret'),
        ]);
        $user->givePermissionTo($permission);
        $this->actingAs($user, 'web');

        return $user;
    }

    /** @test */
    public function pending_pull_skips_a_cancelled_invoice_and_never_claims_it()
    {
        $customer = $this->makeCustomer();

        // A live invoice queued for sync — should be claimed.
        $live = $this->makeInvoice($customer, 0, Invoice::SYNC_PENDING);
        // A cancelled invoice still carrying the pending flag — must be skipped.
        $voided = $this->makeInvoice($customer, Invoice::STATUS_VOIDED, Invoice::SYNC_PENDING);

        $response = $this->pullPending();

        $response->assertOk();
        $response->assertJson(['result' => true]);

        $ids = array_column($response->json('invoices'), 'id');

        $this->assertContains($live->id, $ids, 'Live pending invoice should be claimed.');
        $this->assertNotContains($voided->id, $ids, 'Cancelled invoice must never be claimed for AutoCount.');

        // The live one advances to SYNCING; the voided one is left exactly as-is
        // (still PENDING, never flipped to SYNCING).
        $this->assertSame(Invoice::SYNC_SYNCING, $live->fresh()->sync_status);
        $this->assertSame(Invoice::SYNC_PENDING, $voided->fresh()->sync_status);
    }

    /** @test */
    public function pending_pull_does_not_reclaim_a_cancelled_invoice_stuck_in_syncing()
    {
        $customer = $this->makeCustomer();

        // Stuck-in-syncing rows older than 15 min are normally re-claimed...
        $voided = $this->makeInvoice($customer, Invoice::STATUS_VOIDED, Invoice::SYNC_SYNCING);
        // ...but a cancelled one must not be, regardless of age.
        DB::table('invoices')->where('id', $voided->id)
            ->update(['updated_at' => now()->subMinutes(20)]);

        $response = $this->pullPending();

        $response->assertOk();
        $ids = array_column($response->json('invoices'), 'id');

        $this->assertNotContains($voided->id, $ids, 'A cancelled, stuck-syncing invoice must not be re-claimed.');
    }

    /** @test */
    public function cancelling_a_pending_invoice_clears_the_sync_queue()
    {
        $this->actingAsInvoiceUser();
        $customer = $this->makeCustomer();

        $invoice = $this->makeInvoice($customer, 0, Invoice::SYNC_PENDING);

        $response = $this->post('/invoices/massupdatestatus', [
            'ids' => [$invoice->id],
            'status' => Invoice::STATUS_VOIDED,
        ]);

        $response->assertOk();
        $this->assertSame(1, (int) $response->getContent());

        $invoice->refresh();
        $this->assertSame(Invoice::STATUS_VOIDED, $invoice->status);
        // Pulled out of the queue so the plugin never claims it.
        $this->assertSame(Invoice::SYNC_NONE, $invoice->sync_status);
    }

    /** @test */
    public function a_non_cancel_status_change_leaves_the_sync_queue_untouched()
    {
        $this->actingAsInvoiceUser();
        $customer = $this->makeCustomer();

        $invoice = $this->makeInvoice($customer, 0, Invoice::SYNC_PENDING);

        // Marking "Completed" (status 1) must not disturb the pending sync.
        $response = $this->post('/invoices/massupdatestatus', [
            'ids' => [$invoice->id],
            'status' => 1,
        ]);

        $response->assertOk();

        $invoice->refresh();
        $this->assertSame(1, $invoice->status);
        $this->assertSame(Invoice::SYNC_PENDING, $invoice->sync_status);
    }
}
