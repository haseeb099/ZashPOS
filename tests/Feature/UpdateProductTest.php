<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Role;
use App\Models\Unit;
use Database\Seeders\FirstCustomerDemoSeeder;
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
        Sanctum::actingAs(
            Role::namespace( 'admin' )->users->first(),
            ['*']
        );

        if ( Product::query()->doesntExist() ) {
            $this->seed( FirstCustomerDemoSeeder::class );
        }

        $product = Product::query()->firstOrFail();
        $unit = Unit::query()->whereNotNull( 'group_id' )->first();

        if ( ! $unit instanceof Unit ) {
            $this->markTestSkipped( 'No selling unit is available.' );
        }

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
                            'barcode' => 'QA-1001',
                            'barcode_type' => 'code128',
                            'category_id' => $product->category_id,
                            'description' => __( 'Created via tests' ),
                            'product_type' => 'product',
                            'type' => 'materialized',
                            'sku' => 'sample-sku',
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
