<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\SalesOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

/**
 * Products hidden from the Customer Ordering Page (portal): for every customer
 * (products.portal_hidden) or for chosen customers only. Hidden products are
 * left out of the product list, cannot be added to the cart, and are dropped
 * from checkout and the cart. Uses DatabaseTransactions on the dev DB.
 */
class ProductPortalHidingTest extends TestCase
{
    use DatabaseTransactions;

    private function makeCustomer(): Customer
    {
        $customer = new Customer();
        $customer->forceFill([
            'code'        => 'HIDE-CUST-' . uniqid(),
            'company'     => 'Hide Test Customer',
            'paymentterm' => 0,
            'status'      => 1,
        ]);
        // Older local databases still have these required columns.
        foreach (['name' => 'Hide Test Customer', 'agent_id' => 0, 'supervisor_id' => 0] as $column => $value) {
            if (Schema::hasColumn('customers', $column)) {
                $customer->{$column} = $value;
            }
        }
        $customer->save();

        return $customer;
    }

    private function makeProduct(string $name, bool $hiddenFromAll = false): Product
    {
        return Product::create([
            'code'          => 'HIDE-PROD-' . uniqid(),
            'name'          => $name,
            'price'         => 5.00,
            'status'        => 1,
            'portal_hidden' => $hiddenFromAll,
        ]);
    }

    /** Product names in the portal's product list for this customer. */
    private function listedFor(Customer $customer, string $search): string
    {
        return $this->actingAs($customer, 'customer')
            ->getJson(route('portal.products', ['q' => $search]))
            ->assertOk()
            ->json('html');
    }

    /** @test */
    public function product_hidden_from_all_is_not_listed_for_anyone(): void
    {
        $tag = uniqid('HIDEALL');
        $shown = $this->makeProduct("$tag Shown");
        $hidden = $this->makeProduct("$tag Hidden", true);

        $html = $this->listedFor($this->makeCustomer(), $tag);

        $this->assertStringContainsString($shown->name, $html);
        $this->assertStringNotContainsString($hidden->name, $html);
    }

    /** @test */
    public function product_hidden_from_one_customer_is_still_listed_for_others(): void
    {
        $tag = uniqid('HIDEONE');
        $product = $this->makeProduct("$tag Item");
        $blocked = $this->makeCustomer();
        $other = $this->makeCustomer();
        $product->portalHiddenCustomers()->sync([$blocked->id]);

        $this->assertStringNotContainsString($product->name, $this->listedFor($blocked, $tag));
        $this->assertStringContainsString($product->name, $this->listedFor($other, $tag));
    }

    /** @test */
    public function hidden_product_cannot_be_added_to_the_cart(): void
    {
        $customer = $this->makeCustomer();
        $product = $this->makeProduct('Hide Cart Item');
        $product->portalHiddenCustomers()->sync([$customer->id]);

        $this->actingAs($customer, 'customer')
            ->postJson(route('portal.cart.add'), ['product_id' => $product->id, 'quantity' => 1])
            ->assertStatus(422);

        $this->assertDatabaseMissing('cart_items', ['customer_id' => $customer->id, 'product_id' => $product->id]);
    }

    /** @test */
    public function product_hidden_after_it_went_into_the_cart_is_left_out_of_the_order(): void
    {
        $customer = $this->makeCustomer();
        $keep = $this->makeProduct('Hide Keep Item');
        $drop = $this->makeProduct('Hide Drop Item');
        foreach ([$keep, $drop] as $product) {
            CartItem::create(['customer_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 2]);
        }
        $drop->update(['portal_hidden' => true]);

        $this->actingAs($customer, 'customer')
            ->postJson(route('portal.cart.submit'))
            ->assertOk()
            ->assertJson(['ok' => true]);

        $order = SalesOrder::where('customer_id', $customer->id)->latest('id')->first();
        $this->assertSame([$keep->id], $order->salesorderdetail()->pluck('product_id')->map(fn ($id) => (int) $id)->all());
    }

    /** @test */
    public function only_hidden_products_in_the_cart_means_no_order(): void
    {
        $customer = $this->makeCustomer();
        $product = $this->makeProduct('Hide Only Item');
        CartItem::create(['customer_id' => $customer->id, 'product_id' => $product->id, 'quantity' => 1]);
        $product->portalHiddenCustomers()->sync([$customer->id]);

        $this->actingAs($customer, 'customer')
            ->postJson(route('portal.cart.submit'))
            ->assertStatus(422);

        $this->assertSame(0, SalesOrder::where('customer_id', $customer->id)->count());
    }

    /** @test */
    public function admin_saves_hidden_for_all_and_hidden_customers_on_the_product_form(): void
    {
        $permission = Permission::firstOrCreate(['name' => 'product', 'guard_name' => 'web']);
        $user = User::create([
            'name'     => 'Hide Admin',
            'email'    => 'hide-admin-' . uniqid() . '@example.test',
            'password' => bcrypt('secret'),
        ]);
        $user->givePermissionTo($permission);

        $type = ProductType::create(['name' => 'HIDE TYPE ' . uniqid(), 'status' => 1]);
        $product = $this->makeProduct('Hide Admin Item');
        $a = $this->makeCustomer();
        $b = $this->makeCustomer();

        $this->actingAs($user, 'web')
            ->get(route('products.edit', Crypt::encrypt($product->id)))
            ->assertOk()
            ->assertSee('Customer Ordering Page')
            ->assertSee('Hide from these customers');

        $this->actingAs($user, 'web')
            ->put(route('products.update', Crypt::encrypt($product->id)), [
                'code'                       => $product->code,
                'name'                       => $product->name,
                'price'                      => 5,
                'status'                     => 1,
                'type_ids'                   => [$type->id],
                'portal_hidden'              => 0,
                'portal_hidden_customer_ids' => [$a->id, $b->id],
            ])
            ->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertFalse($product->portal_hidden);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $product->portalHiddenCustomers()->pluck('customers.id')->map(fn ($id) => (int) $id)->all());

        $this->actingAs($user, 'web')
            ->put(route('products.update', Crypt::encrypt($product->id)), [
                'code'          => $product->code,
                'name'          => $product->name,
                'price'         => 5,
                'status'        => 1,
                'type_ids'      => [$type->id],
                'portal_hidden' => 1,
            ])
            ->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertTrue($product->portal_hidden);
        $this->assertSame(0, $product->portalHiddenCustomers()->count());
    }
}
