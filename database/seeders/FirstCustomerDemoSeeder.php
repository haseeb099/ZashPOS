<?php

namespace Database\Seeders;

use App\Classes\PasswordPolicy;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\PaymentType;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductHistory;
use App\Models\ProductUnitQuantity;
use App\Models\Register;
use App\Models\Role;
use App\Models\Tax;
use App\Models\TaxGroup;
use App\Models\Unit;
use App\Models\UnitGroup;
use App\Models\User;
use App\Services\ProductService;
use App\Services\SetupService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class FirstCustomerDemoSeeder extends Seeder
{
    public const STORE_ADDRESS = '12 Market Street';

    public const STORE_PHONE = '020 7946 0991';

    /**
     * A small catalog a cashier can sell on a fresh install.
     */
    public function run(): void
    {
        $admin = User::query()->orderBy( 'id' )->first();

        if ( ! $admin instanceof User ) {
            throw new \RuntimeException( 'Install ZashPOS before seeding the demo catalog.' );
        }

        Auth::login( $admin );

        $category = $this->category( $admin, 'Beverages', 'Drinks sold at the counter.' );
        $this->category( $admin, 'Household', 'Everyday household items.' );

        $unit = $this->pieceUnit( $admin );
        $taxGroup = $this->taxGroup( $admin );

        $customerGroup = CustomerGroup::query()->where( 'name', 'Retail' )->first() ?? new CustomerGroup;
        $customerGroup->name = 'Retail';
        $customerGroup->description = 'Walk-in retail customers.';
        $customerGroup->author_id = $customerGroup->author_id ?: $admin->id;
        $customerGroup->save();

        $jane = $this->customer( $admin, $customerGroup );
        $walkIn = app( SetupService::class )->ensureWalkInCustomer( $admin );
        $this->cashier( $admin );
        $this->register( $admin );
        $this->products( $admin, $category, $unit, $taxGroup );
        $this->posDefaults( $walkIn, $jane, $customerGroup );
        $this->storeContact();

        if ( PaymentType::query()->where( 'identifier', 'cash-payment' )->doesntExist() ) {
            throw new \RuntimeException( 'Default payment types are missing. Run ns:setup before the demo seeder.' );
        }
    }

    private function category( User $admin, string $name, string $description ): ProductCategory
    {
        $category = ProductCategory::query()->firstOrNew( [ 'name' => $name ] );
        $category->name = $name;
        $category->description = $description;
        $category->author_id = $category->author_id ?: $admin->id;
        $category->displays_on_pos = true;
        $category->save();

        return $category;
    }

    private function pieceUnit( User $admin ): Unit
    {
        $group = UnitGroup::query()->firstOrNew( [ 'name' => 'Countable' ] );
        $group->name = 'Countable';
        $group->description = 'Items sold by the piece.';
        $group->author_id = $group->author_id ?: $admin->id;
        $group->save();

        $unit = Unit::query()->firstOrNew( [ 'identifier' => 'piece' ] );
        $unit->name = 'Piece';
        $unit->identifier = 'piece';
        $unit->description = 'A single item.';
        $unit->author_id = $unit->author_id ?: $admin->id;
        $unit->group_id = $group->id;
        $unit->value = 1;
        $unit->base_unit = true;
        $unit->save();

        return $unit;
    }

    private function taxGroup( User $admin ): TaxGroup
    {
        $group = TaxGroup::query()->firstOrNew( [ 'name' => 'Standard VAT' ] );
        $group->name = 'Standard VAT';
        $group->description = '10% exclusive VAT applied from the product tax group.';
        $group->author_id = $group->author_id ?: $admin->id;
        $group->save();

        $tax = Tax::query()->firstOrNew( [
            'tax_group_id' => $group->id,
            'name' => 'VAT 10%',
        ] );
        $tax->name = 'VAT 10%';
        $tax->description = 'Standard rate.';
        $tax->rate = 10;
        $tax->tax_group_id = $group->id;
        $tax->author_id = $tax->author_id ?: $admin->id;
        $tax->save();

        return $group;
    }

    private function customer( User $admin, CustomerGroup $group ): Customer
    {
        $customer = Customer::withoutGlobalScopes()->where( 'email', 'jane@zashpos.test' )->first() ?? new Customer;
        $customer->username = $customer->username ?: 'jane.doe';
        $customer->first_name = 'Jane';
        $customer->last_name = 'Doe';
        $customer->email = 'jane@zashpos.test';
        $customer->password = $customer->password ?: Hash::make( PasswordPolicy::generate() );
        $customer->active = false;
        $customer->group_id = $group->id;
        $customer->author_id = $customer->author_id ?: $admin->id;
        $customer->save();

        $user = User::query()->find( $customer->id );

        if ( $user instanceof User ) {
            $user->assignRole( Role::STORECUSTOMER );
        }

        return $customer;
    }

    /**
     * A cashier with a strong password. ZASHPOS_DEMO_PASSWORD sets it (and
     * resets it on every run); otherwise a new cashier gets a random password
     * that is printed once. No activation token, so sign-in does not send them
     * through the set-new-password screen.
     */
    private function cashier( User $admin ): void
    {
        $cashier = User::query()->where( 'username', 'cashier' )->first() ?? new User;
        $cashier->username = 'cashier';
        $cashier->email = $cashier->email ?: 'cashier@zashpos.test';
        $cashier->first_name = $cashier->first_name ?: 'Casey';
        $cashier->last_name = $cashier->last_name ?: 'Cashier';
        $cashier->active = true;
        $cashier->author_id = $cashier->author_id ?: $admin->id;
        $cashier->activation_token = null;
        $cashier->activation_expiration = null;

        $configured = (string) config( 'nexopos.demo_password', '' );

        if ( $configured !== '' ) {
            if ( $error = PasswordPolicy::firstError( $configured ) ) {
                throw new \InvalidArgumentException( 'ZASHPOS_DEMO_PASSWORD: ' . $error );
            }

            $cashier->password = Hash::make( $configured );
        } elseif ( ! $cashier->exists || $cashier->password === null || $cashier->password === '' ) {
            $password = PasswordPolicy::generate();
            $cashier->password = Hash::make( $password );
            $this->command?->warn( sprintf( 'Demo cashier "cashier" password: %s (shown once, change it after sign-in).', $password ) );
        }

        $cashier->save();
        $cashier->assignRole( Role::STORECASHIER );
    }

    /**
     * Point the POS at the walk-in customer and keep the admin-password
     * permission prompt off. A missing default customer makes the POS show
     * a blocking notice over the register picker. Jane Doe is a sample
     * customer and must not stay the default after an earlier demo run.
     */
    private function posDefaults( Customer $walkIn, Customer $jane, CustomerGroup $group ): void
    {
        $options = ns()->option;
        $defaultCustomer = $options->get( 'ns_customers_default' );
        $pointsAtJane = (string) $defaultCustomer === (string) $jane->id;

        if ( in_array( $defaultCustomer, [ null, false, '', 'no' ], true ) || $pointsAtJane ) {
            $options->set( 'ns_customers_default', $walkIn->id );
        }

        $defaultGroup = $options->get( 'ns_customers_default_group' );

        if ( $defaultGroup === null || $defaultGroup === false || $defaultGroup === '' || $defaultGroup === 'no' ) {
            $options->set( 'ns_customers_default_group', $group->id );
        }

        if ( $options->get( 'ns_pos_action_permission_enabled' ) === null || $options->get( 'ns_pos_action_permission_enabled' ) === '' ) {
            $options->set( 'ns_pos_action_permission_enabled', 'no' );
        }
    }

    /**
     * Receipts read ns_store_address and ns_store_phone. Fill them only
     * when the store has not already set a value.
     */
    private function storeContact(): void
    {
        $options = ns()->option;

        if ( in_array( $options->get( 'ns_store_address' ), [ null, false, '' ], true ) ) {
            $options->set( 'ns_store_address', self::STORE_ADDRESS );
        }

        if ( in_array( $options->get( 'ns_store_phone' ), [ null, false, '' ], true ) ) {
            $options->set( 'ns_store_phone', self::STORE_PHONE );
        }
    }

    private function register( User $admin ): void
    {
        $register = Register::query()->firstOrNew( [ 'name' => 'Main Register' ] );
        $register->name = 'Main Register';
        $register->status = $register->status ?: Register::STATUS_CLOSED;
        $register->description = 'Front counter register.';
        $register->author_id = $register->author_id ?: $admin->id;
        $register->balance = $register->balance ?? 0;
        $register->save();
    }

    private function products( User $admin, ProductCategory $category, Unit $unit, TaxGroup $taxGroup ): void
    {
        $products = [
            [ 'name' => 'Cola', 'sku' => 'QA-1001', 'price' => 1.50, 'stock' => 50 ],
            [ 'name' => 'Dish Soap', 'sku' => 'QA-1002', 'price' => 3.74, 'stock' => 40 ],
            [ 'name' => 'Blueberry Muffin', 'sku' => 'QA-3003', 'price' => 2.50, 'stock' => 12 ],
        ];

        $productService = app( ProductService::class );

        foreach ( $products as $item ) {
            $product = $this->existingDemoProduct( $productService, $item[ 'sku' ] );

            if ( ! $product instanceof Product ) {
                $created = $productService->create( [
                    'name' => $item[ 'name' ],
                    'product_type' => 'product',
                    'type' => Product::TYPE_MATERIALIZED,
                    'category_id' => $category->id,
                    'barcode' => $this->availableDemoBarcode( $productService, $item[ 'sku' ] ),
                    'barcode_type' => 'code128',
                    'sku' => $item[ 'sku' ],
                    'status' => 'available',
                    'stock_management' => Product::STOCK_MANAGEMENT_ENABLED,
                    'tax_group_id' => $taxGroup->id,
                    'tax_type' => 'exclusive',
                    'description' => 'Demo product.',
                    'author_id' => $admin->id,
                    'units' => [
                        'unit_group' => $unit->group_id,
                        'selling_group' => [
                            [
                                'sale_price_edit' => $item[ 'price' ],
                                'wholesale_price_edit' => $item[ 'price' ],
                                'unit_id' => $unit->id,
                            ],
                        ],
                    ],
                ] );

                $product = $created[ 'data' ][ 'product' ] ?? null;
            }

            if ( ! $product instanceof Product ) {
                continue;
            }

            $quantity = ProductUnitQuantity::query()
                ->where( 'product_id', $product->id )
                ->where( 'unit_id', $unit->id )
                ->first();

            if ( $quantity instanceof ProductUnitQuantity && (float) $quantity->quantity > 0 ) {
                continue;
            }

            $productService->stockAdjustment( ProductHistory::ACTION_ADDED, [
                'product_id' => $product->id,
                'unit_id' => $unit->id,
                'quantity' => $item[ 'stock' ],
                'unit_price' => $item[ 'price' ],
                'author' => $admin->id,
            ] );
        }
    }

    /**
     * A previous run, or another catalog row, may already own the demo SKU or barcode.
     */
    private function existingDemoProduct( ProductService $productService, string $sku ): ?Product
    {
        $bySku = $productService->getProductUsingSKU( $sku );

        if ( $bySku instanceof Product ) {
            return $bySku;
        }

        $byBarcode = $productService->getProductUsingBarcode( $sku );

        if ( ! $byBarcode instanceof Product ) {
            return null;
        }

        if ( $byBarcode->sku === null || $byBarcode->sku === '' || $byBarcode->sku === $sku ) {
            $byBarcode->sku = $sku;
            $byBarcode->save();

            return $byBarcode;
        }

        return null;
    }

    private function availableDemoBarcode( ProductService $productService, string $preferred ): string
    {
        $barcode = $preferred;
        $suffix = 2;

        while (
            $productService->getProductUsingBarcode( $barcode ) instanceof Product
            || $productService->getProductUsingSKU( $barcode ) instanceof Product
        ) {
            $barcode = $preferred . '-' . $suffix;
            $suffix++;
        }

        return $barcode;
    }
}
