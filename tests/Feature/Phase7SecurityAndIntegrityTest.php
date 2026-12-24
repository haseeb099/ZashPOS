<?php

namespace Tests\Feature;

use App\Exceptions\NotAllowedException;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Tax;
use App\Models\TaxGroup;
use App\Models\Unit;
use App\Models\UnitGroup;
use App\Services\CustomerService;
use App\Services\EnvEditor;
use App\Services\ModulesService;
use App\Services\OrdersService;
use App\Services\ProductService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;
use ZipArchive;

class Phase7SecurityAndIntegrityTest extends TestCase
{
    use WithAuthentication;

    public function test_flat_discount_without_discount_percentage_succeeds_and_negative_flat_discount_is_rejected(): void
    {
        $this->attemptAuthenticate();

        $product = Product::notGrouped()->with( 'unit_quantities' )->firstOrFail();
        $unitQuantity = $product->unit_quantities->firstOrFail();
        $customer = Customer::firstOrFail();

        /** @var OrdersService $ordersService */
        $ordersService = app()->make( OrdersService::class );

        $unitPrice = max( 10.0, (float) $unitQuantity->sale_price );
        $validResult = $ordersService->create( [
            'customer_id' => $customer->id,
            'type' => ['identifier' => 'takeaway'],
            'discount_type' => 'flat',
            'discount' => 2.00,
            'products' => [[
                'product_id' => $product->id,
                'unit_quantity_id' => $unitQuantity->id,
                'quantity' => 1,
                'unit_price' => $unitPrice,
            ]],
            'payments' => [[
                'identifier' => 'cash-payment',
                'value' => $unitPrice,
            ]],
        ] );

        $this->assertSame( 'success', $validResult['status'] );
        /** @var Order $createdOrder */
        $createdOrder = $validResult['data']['order'];
        $this->assertEqualsWithDelta( 2.00, (float) $createdOrder->discount, 0.01 );

        $negativeRejected = false;
        try {
            $ordersService->create( [
                'customer_id' => $customer->id,
                'type' => ['identifier' => 'takeaway'],
                'discount_type' => 'flat',
                'discount' => -15.00,
                'products' => [[
                    'product_id' => $product->id,
                    'unit_quantity_id' => $unitQuantity->id,
                    'quantity' => 1,
                    'unit_price' => $unitPrice,
                ]],
                'payments' => [[
                    'identifier' => 'cash-payment',
                    'value' => $unitPrice,
                ]],
            ] );
        } catch ( NotAllowedException ) {
            $negativeRejected = true;
        }

        $this->assertTrue( $negativeRejected, 'Negative flat discount must be rejected with NotAllowedException.' );
    }

    public function test_module_upload_rejects_zip_slip_traversal_and_unsafe_namespace(): void
    {
        $this->attemptAuthenticate();

        /** @var ModulesService $modulesService */
        $modulesService = app()->make( ModulesService::class );

        $tempDir = storage_path( 'framework/testing' );
        if ( ! is_dir( $tempDir ) ) {
            mkdir( $tempDir, 0775, true );
        }

        $zipSlipPath = $tempDir . DIRECTORY_SEPARATOR . 'zip-slip-' . Str::random( 8 ) . '.zip';
        $zip = new ZipArchive;
        $this->assertTrue( $zip->open( $zipSlipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE ) === true );
        $zip->addFromString( '../evil-shell.php', '<?php echo "pwned";' );
        $zip->close();

        $zipSlipUpload = new UploadedFile( $zipSlipPath, 'evil-slip.zip', 'application/zip', null, true );
        $slipResponse = $modulesService->installFromMarketplace( $zipSlipUpload );
        @unlink( $zipSlipPath );

        $this->assertSame( 'error', $slipResponse['status'] );
        $this->assertStringContainsString( 'unsafe file paths', strtolower( $slipResponse['message'] ) );
        $this->assertFileDoesNotExist( base_path( 'modules/evil-shell.php' ) );

        $badNamespaceZipPath = $tempDir . DIRECTORY_SEPARATOR . 'bad-ns-' . Str::random( 8 ) . '.zip';
        $zip2 = new ZipArchive;
        $this->assertTrue( $zip2->open( $badNamespaceZipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE ) === true );
        $badXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<module>
    <namespace>../../Evil&amp;whoami</namespace>
    <version>1.0.0</version>
    <name>Bad Module</name>
</module>
XML;
        $zip2->addFromString( 'BadMod/config.xml', $badXml );
        $zip2->addFromString( 'BadMod/Providers/ServiceProvider.php', '<?php namespace Modules\\BadMod\\Providers;' );
        $zip2->close();

        $badNsUpload = new UploadedFile( $badNamespaceZipPath, 'bad-ns.zip', 'application/zip', null, true );
        $badNsResponse = $modulesService->installFromMarketplace( $badNsUpload );
        @unlink( $badNamespaceZipPath );

        $this->assertContains( $badNsResponse['status'], ['error', 'danger'] );
        $this->assertStringContainsString( 'invalid module', strtolower( $badNsResponse['message'] ) );
    }

    public function test_dependable_guards_protect_in_use_tax_group_unit_and_orphaned_order_product(): void
    {
        $this->attemptAuthenticate();
        $authorId = (int) Auth::id();

        $unitGroup = new UnitGroup;
        $unitGroup->name = 'Phase7 Guard Group ' . Str::random( 5 );
        $unitGroup->author_id = $authorId;
        $unitGroup->save();

        $unit = new Unit;
        $unit->name = 'Phase7 Unit ' . Str::random( 5 );
        $unit->identifier = 'p7-unit-' . strtolower( Str::random( 5 ) );
        $unit->value = 1;
        $unit->base_unit = true;
        $unit->group_id = $unitGroup->id;
        $unit->author_id = $authorId;
        $unit->save();

        $taxGroup = new TaxGroup;
        $taxGroup->name = 'Phase7 VAT Group ' . Str::random( 5 );
        $taxGroup->author_id = $authorId;
        $taxGroup->save();

        $tax = new Tax;
        $tax->name = 'Phase7 20%';
        $tax->tax_group_id = $taxGroup->id;
        $tax->rate = 20;
        $tax->author_id = $authorId;
        $tax->save();

        $category = ProductCategory::firstOrFail();
        /** @var ProductService $productService */
        $productService = app()->make( ProductService::class );
        $created = $productService->create( [
            'name' => 'Phase7 Guarded Product ' . Str::random( 5 ),
            'product_type' => 'product',
            'type' => 'materialized',
            'status' => 'available',
            'stock_management' => 'enabled',
            'category_id' => $category->id,
            'tax_group_id' => $taxGroup->id,
            'tax_type' => 'inclusive',
            'sku' => 'P7-GUARD-' . strtoupper( Str::random( 6 ) ),
            'barcode' => 'P7-GUARD-' . strtoupper( Str::random( 6 ) ),
            'barcode_type' => 'code128',
            'units' => [
                'unit_group' => $unitGroup->id,
                'accurate_tracking' => false,
                'selling_group' => [[
                    'unit_id' => $unit->id,
                    'sale_price_edit' => 12.00,
                    'wholesale_price_edit' => 10.00,
                    'cogs' => 5.00,
                    'Preview' => '',
                ]],
            ],
        ] );
        /** @var Product $product */
        $product = $created['data']['product'];

        $unitBlocked = false;
        try {
            $unit->delete();
        } catch ( NotAllowedException ) {
            $unitBlocked = true;
        }
        $this->assertTrue( $unitBlocked, 'Deleting a Unit attached to a ProductUnitQuantity must be blocked.' );

        $taxGroupBlocked = false;
        try {
            $taxGroup->delete();
        } catch ( NotAllowedException ) {
            $taxGroupBlocked = true;
        }
        $this->assertTrue( $taxGroupBlocked, 'Deleting a TaxGroup attached to a Product must be blocked.' );

        $orphanOrderProduct = new OrderProduct;
        $orphanOrderProduct->order_id = 99999999;
        $orphanOrderProduct->product_id = $product->id;
        $orphanOrderProduct->product_category_id = $category->id;
        $orphanOrderProduct->name = $product->name;
        $orphanOrderProduct->unit_id = $unit->id;
        $orphanOrderProduct->unit_quantity_id = $product->unit_quantities()->firstOrFail()->id;
        $orphanOrderProduct->unit_name = $unit->name;
        $orphanOrderProduct->quantity = 1;
        $orphanOrderProduct->unit_price = 12.00;
        $orphanOrderProduct->total_price = 12.00;
        $orphanOrderProduct->total_price_net = 10.00;
        $orphanOrderProduct->save();

        $productBlocked = false;
        try {
            $product->delete();
        } catch ( NotAllowedException ) {
            $productBlocked = true;
        } finally {
            $orphanOrderProduct->delete();
        }
        $this->assertTrue( $productBlocked, 'Deleting a Product referenced by an OrderProduct must be blocked cleanly even if parent Order is missing.' );
    }

    public function test_env_editor_preserves_dollar_and_backslash_sequences_and_stringables(): void
    {
        $tempEnv = storage_path( 'framework/testing/.env.p7-' . Str::random( 6 ) );
        file_put_contents( $tempEnv, "APP_NAME=ZashPOS\nDB_PASSWORD=initial\nREVERB_APP_SECRET=old\n" );

        try {
            $editor = new EnvEditor( $tempEnv );
            $editor->set( 'DB_PASSWORD', 'Pa$$1\2\99!Complex' );
            $editor->set( 'REVERB_APP_SECRET', Str::of( 'secret$0\path' ) );

            $raw = (string) file_get_contents( $tempEnv );
            $this->assertStringContainsString( 'DB_PASSWORD="Pa$$1\\\\2\\\\99!Complex"', $raw );
            $this->assertStringContainsString( 'REVERB_APP_SECRET="secret$0\\\\path"', $raw );
        } finally {
            @unlink( $tempEnv );
        }
    }

    public function test_customer_service_create_populates_required_user_columns_when_omitted(): void
    {
        $this->attemptAuthenticate();

        /** @var CustomerService $customerService */
        $customerService = app()->make( CustomerService::class );
        $created = $customerService->create( [
            'first_name' => 'MariaDBStrict',
            'last_name' => 'Customer',
        ] );

        $this->assertSame( 'success', $created['status'] );
        /** @var Customer $customer */
        $customer = $created['data']['customer'];
        $this->assertNotEmpty( $customer->username );
        $this->assertNotEmpty( $customer->email );
        $this->assertNotEmpty( $customer->password );
        $this->assertNotNull( $customer->group_id );
    }
}
