<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\Unit;
use Database\Seeders\FirstCustomerDemoSeeder;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UpdateProductTest extends TestCase
{
    /**
     * A basic feature test example.
     *
     * @return void
     */
    public function test_create_product()
    {
        $admin = Role::namespace( 'admin' )->users->first();

        if ( Product::query()->doesntExist() ) {
            Auth::login( $admin );
            $this->seed( FirstCustomerDemoSeeder::class );
        }

        Sanctum::actingAs(
            $admin,
            ['*']
        );

        $product = Product::query()->firstOrFail();
        $unit = Unit::query()->whereNotNull( 'group_id' )->first();

        if ( ! $unit instanceof Unit ) {
            $this->markTestSkipped( 'No selling unit is available.' );
        }

        $suffix = $product->id . '-' . str_replace( '.', '', uniqid( '', true ) );
        $barcode = 'QA-UPD-' . $suffix;
        $sku = 'sample-sku-' . $suffix;

        $response = $this
            ->withSession( $this->app[ 'session' ]->all() )
            ->json( 'PUT', '/api/products/' . $product->id, [
                'name' => 'Sample Product',
                'variations' => [
                    [
                        '$primary' => true,
                        'expiracy' => [
                            'expires' => 0,
                            'on_expiration' => 'prevent_sales',
                        ],
                        'identification' => [
                            'barcode' => $barcode,
                            'barcode_type' => 'code128',
                            'category_id' => $product->category_id,
                            'description' => __( 'Created via tests' ),
                            'product_type' => 'product',
                            'type' => 'materialized',
                            'sku' => $sku,
                            'status' => 'available',
                            'stock_management' => 'enabled',
                        ],
                        'images' => [],
                        'groups' => [],
                        'taxes' => [
                            'tax_group_id' => 1,
                            'tax_type' => 'exclusive',
                        ],
                        'units' => [
                            'selling_group' => [
                                [
                                    'sale_price_edit' => 10,
                                    'wholesale_price_edit' => 9.55,
                                    'unit_id' => $unit->id,
                                ],
                            ],
                            'unit_group' => $unit->group_id,
                        ],
                    ],
                ],
            ] );

        $response->assertStatus( 200 );
    }
}
