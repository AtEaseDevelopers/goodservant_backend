<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/**
 * The AutoCount customer push carries the debtor's second description (the
 * "Company Name 2" / second-description line on the Debtor master). The OMS
 * stores it verbatim in `second_description`.
 *
 * Unlike debtor_type / credit_term, this field is also OMS-editable in the
 * admin, so it is NON-DESTRUCTIVE: a non-empty AutoCount value overwrites, but
 * a blank or absent value leaves a manually-entered OMS value untouched (same
 * rule as phone / address / email).
 *
 * Uses DatabaseTransactions so the dev DB is rolled back, never rebuilt.
 */
class AutoCountSecondDescriptionSyncTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.autocount.token' => 'test-token', 'services.autocount.dry_run' => false]);
    }

    private function headers(): array
    {
        return ['X-AutoCount-Token' => 'test-token'];
    }

    private function sync(array $customer): void
    {
        $this->postJson('/api/v1/autocount/customers', [
            'customers' => [$customer],
        ], $this->headers())->assertOk()->assertJson(['result' => true]);
    }

    /** @test */
    public function it_stores_the_second_description_from_autocount()
    {
        $code = 'SD-' . uniqid();

        $this->sync(['code' => $code, 'company' => 'Acme Sdn Bhd', 'second_description' => '艾克米有限公司']);

        $customer = Customer::where('code', $code)->firstOrFail();
        $this->assertSame('艾克米有限公司', $customer->second_description);
    }

    /** @test */
    public function a_non_empty_resync_overwrites_the_stored_second_description()
    {
        $code = 'SD-' . uniqid();

        $this->sync(['code' => $code, 'company' => 'Acme', 'second_description' => 'Old Line']);
        $this->sync(['code' => $code, 'company' => 'Acme', 'second_description' => 'New Line']);

        $this->assertSame('New Line', Customer::where('code', $code)->firstOrFail()->second_description);
    }

    /** @test */
    public function an_absent_second_description_leaves_the_stored_value_untouched()
    {
        $code = 'SD-' . uniqid();

        $this->sync(['code' => $code, 'company' => 'Acme', 'second_description' => 'Keep Me']);
        // Re-sync without the key at all (plugin omits it when blank).
        $this->sync(['code' => $code, 'company' => 'Acme']);

        $this->assertSame('Keep Me', Customer::where('code', $code)->firstOrFail()->second_description);
    }

    /** @test */
    public function a_blank_second_description_does_not_wipe_the_stored_value()
    {
        $code = 'SD-' . uniqid();

        $this->sync(['code' => $code, 'company' => 'Acme', 'second_description' => 'Keep Me']);
        // An explicit blank must NOT clear an OMS-editable field.
        $this->sync(['code' => $code, 'company' => 'Acme', 'second_description' => '']);

        $this->assertSame('Keep Me', Customer::where('code', $code)->firstOrFail()->second_description);
    }
}
