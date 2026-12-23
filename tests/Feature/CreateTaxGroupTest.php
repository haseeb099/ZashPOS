<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\TaxGroup;
use Illuminate\Support\Str;
use Tests\TestCase;
use Tests\Traits\WithAuthentication;
use Tests\Traits\WithTaxTest;

class CreateTaxGroupTest extends TestCase
{
    use WithAuthentication, WithTaxTest;

    /**
     * A basic feature test example.
     *
     * @return void
     */
    public function test_create_tax_group()
    {
        $this->attemptAuthenticate();
        $this->attemptCreateTaxGroup();
    }

    public function test_delete_tax_group_checks_product_dependencies_without_fatal(): void
    {
        $this->attemptAuthenticate();

        $unusedGroup = new TaxGroup;
        $unusedGroup->name = 'Unused VAT Group ' . Str::random( 6 );
        $unusedGroup->author_id = auth()->id();
        $unusedGroup->save();

        $deleteUnused = $this->withSession( $this->app[ 'session' ]->all() )
            ->json( 'DELETE', 'api/crud/ns.taxes-groups/' . $unusedGroup->id );

        $deleteUnused->assertOk();
        $this->assertNull( TaxGroup::find( $unusedGroup->id ) );

        $product = Product::first();

        if ( $product instanceof Product ) {
            $boundGroup = new TaxGroup;
            $boundGroup->name = 'Bound VAT Group ' . Str::random( 6 );
            $boundGroup->author_id = auth()->id();
            $boundGroup->save();

            $previousTaxGroupId = $product->tax_group_id;
            $product->tax_group_id = $boundGroup->id;
            $product->save();

            try {
                $deleteBound = $this->withSession( $this->app[ 'session' ]->all() )
                    ->json( 'DELETE', 'api/crud/ns.taxes-groups/' . $boundGroup->id );

                $this->assertContains( $deleteBound->status(), [ 401, 403, 409, 422 ] );
                $this->assertNotNull( TaxGroup::find( $boundGroup->id ) );
            } finally {
                $product->tax_group_id = $previousTaxGroupId;
                $product->save();
                $boundGroup->delete();
            }
        }
    }
}
