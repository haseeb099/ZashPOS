<?php

namespace Tests\Feature;

use App\Exceptions\NotAllowedException;
use App\Models\Coupon;
use App\Models\CouponCategory;
use App\Models\CouponProduct;
use App\Models\Product;
use App\Services\CustomerService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CouponEligibilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_product_restricted_coupon_accepts_only_eligible_products(): void
    {
        $coupon = $this->createCoupon();
        $eligibleProduct = $this->makeProduct( 1001, 2001 );

        $this->attachProductRestriction( $coupon, $eligibleProduct );

        $result = app( CustomerService::class )->checkCouponExistence(
            [ 'coupon_id' => $coupon->id ],
            [ 'products' => [
                [ 'product' => $eligibleProduct, 'quantity' => 2 ],
                [ 'product' => $eligibleProduct, 'quantity' => 1 ],
            ] ]
        );

        $this->assertTrue( $coupon->is( $result ) );
    }

    public function test_product_restricted_coupon_rejects_any_ineligible_product(): void
    {
        $coupon = $this->createCoupon();
        $eligibleProduct = $this->makeProduct( 1002, 2002 );
        $ineligibleProduct = $this->makeProduct( 1003, 2002 );

        $this->attachProductRestriction( $coupon, $eligibleProduct );

        $this->expectException( NotAllowedException::class );

        app( CustomerService::class )->checkCouponExistence(
            [ 'coupon_id' => $coupon->id ],
            [ 'products' => [
                [ 'product' => $eligibleProduct ],
                [ 'product' => $ineligibleProduct ],
            ] ]
        );
    }

    public function test_product_restricted_coupon_rejects_an_empty_cart(): void
    {
        $coupon = $this->createCoupon();
        $eligibleProduct = $this->makeProduct( 1004, 2003 );

        $this->attachProductRestriction( $coupon, $eligibleProduct );
        $this->expectException( NotAllowedException::class );

        app( CustomerService::class )->checkCouponExistence(
            [ 'coupon_id' => $coupon->id ],
            [ 'products' => [] ]
        );
    }

    public function test_category_restricted_coupon_rejects_any_ineligible_category(): void
    {
        $coupon = $this->createCoupon();
        $eligibleProduct = $this->makeProduct( 1005, 2004 );
        $ineligibleProduct = $this->makeProduct( 1006, 2005 );

        $couponCategory = new CouponCategory;
        $couponCategory->coupon_id = $coupon->id;
        $couponCategory->category_id = $eligibleProduct->category_id;
        $couponCategory->save();

        $result = app( CustomerService::class )->checkCouponExistence(
            [ 'coupon_id' => $coupon->id ],
            [ 'products' => [
                [ 'product' => $eligibleProduct ],
            ] ]
        );

        $this->assertTrue( $coupon->is( $result ) );
        $this->expectException( NotAllowedException::class );

        app( CustomerService::class )->checkCouponExistence(
            [ 'coupon_id' => $coupon->id ],
            [ 'products' => [
                [ 'product' => $eligibleProduct ],
                [ 'product' => $ineligibleProduct ],
            ] ]
        );
    }

    public function test_category_restricted_coupon_rejects_an_empty_cart(): void
    {
        $coupon = $this->createCoupon();
        $eligibleProduct = $this->makeProduct( 1009, 2008 );

        $this->attachCategoryRestriction( $coupon, $eligibleProduct->category_id );
        $this->expectException( NotAllowedException::class );

        app( CustomerService::class )->checkCouponExistence(
            [ 'coupon_id' => $coupon->id ],
            [ 'products' => [] ]
        );
    }

    public function test_coupon_with_product_and_category_restrictions_accepts_only_their_intersection(): void
    {
        $coupon = $this->createCoupon();
        $eligibleProduct = $this->makeProduct( 1010, 2009 );
        $productWithIneligibleCategory = $this->makeProduct( 1011, 2010 );

        $this->attachProductRestriction( $coupon, $eligibleProduct );
        $this->attachProductRestriction( $coupon, $productWithIneligibleCategory );
        $this->attachCategoryRestriction( $coupon, $eligibleProduct->category_id );

        $result = app( CustomerService::class )->checkCouponExistence(
            [ 'coupon_id' => $coupon->id ],
            [ 'products' => [ [ 'product' => $eligibleProduct ] ] ]
        );

        $this->assertTrue( $coupon->is( $result ) );
        $this->expectException( NotAllowedException::class );

        app( CustomerService::class )->checkCouponExistence(
            [ 'coupon_id' => $coupon->id ],
            [ 'products' => [ [ 'product' => $productWithIneligibleCategory ] ] ]
        );
    }

    public function test_unrestricted_coupon_accepts_any_products(): void
    {
        $coupon = $this->createCoupon();

        $result = app( CustomerService::class )->checkCouponExistence(
            [ 'coupon_id' => $coupon->id ],
            [ 'products' => [
                [ 'product' => $this->makeProduct( 1007, 2006 ) ],
                [ 'product' => $this->makeProduct( 1008, 2007 ) ],
            ] ]
        );

        $this->assertTrue( $coupon->is( $result ) );
    }

    public function test_daily_window_allows_the_current_hour_and_does_not_mutate_the_clock(): void
    {
        $before = ns()->date->format( 'Y-m-d H:i:s' );
        $coupon = $this->createCoupon();
        $coupon->valid_until = null;
        $coupon->valid_hours_start = now()->setTime( 0, 0, 0 )->toDateTimeString();
        $coupon->valid_hours_end = now()->setTime( 23, 59, 59 )->toDateTimeString();
        $coupon->save();

        $result = app( CustomerService::class )->checkCouponExistence(
            [ 'coupon_id' => $coupon->id ],
            [ 'products' => [
                [ 'product' => $this->makeProduct( 1101, 2101 ) ],
            ] ]
        );

        $this->assertTrue( $coupon->is( $result ) );
        $this->assertSame( $before, ns()->date->format( 'Y-m-d H:i:s' ) );
    }

    public function test_daily_window_rejects_a_coupon_outside_its_hours(): void
    {
        Carbon::setTestNow( Carbon::parse( '2026-06-01 15:00:00' ) );

        $coupon = $this->createCoupon();
        $coupon->valid_until = null;
        $coupon->valid_hours_start = '2020-01-01 18:00:00';
        $coupon->valid_hours_end = '2020-01-01 20:00:00';
        $coupon->save();

        $this->expectException( NotAllowedException::class );
        $this->expectExceptionMessage( 'at this moment' );

        app( CustomerService::class )->checkCouponExistence(
            [ 'coupon_id' => $coupon->id ],
            [ 'products' => [
                [ 'product' => $this->makeProduct( 1102, 2102 ) ],
            ] ]
        );
    }

    public function test_empty_hour_fields_do_not_restrict_the_coupon(): void
    {
        $coupon = $this->createCoupon();
        $coupon->valid_hours_start = null;
        $coupon->valid_hours_end = null;
        $coupon->valid_until = null;
        $coupon->save();

        $service = app( CustomerService::class );
        $result = $service->checkCouponExistence(
            [ 'coupon_id' => $coupon->id ],
            [ 'products' => [
                [ 'product' => $this->makeProduct( 1103, 2103 ) ],
            ] ]
        );

        $this->assertTrue( $coupon->is( $result ) );
        $this->assertTrue( $service->couponIsWithinDailyWindow( $coupon, Carbon::parse( '2026-01-01 23:15:00' ) ) );

        $coupon->valid_hours_start = '2020-01-01 22:00:00';
        $coupon->valid_hours_end = '2020-01-01 02:00:00';

        $this->assertTrue( $service->couponIsWithinDailyWindow( $coupon, Carbon::parse( '2026-06-01 23:30:00' ) ) );
        $this->assertFalse( $service->couponIsWithinDailyWindow( $coupon, Carbon::parse( '2026-06-01 12:00:00' ) ) );
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function createCoupon(): Coupon
    {
        return Coupon::factory()->create( [ 'author_id' => 1 ] );
    }

    private function attachProductRestriction( Coupon $coupon, Product $product ): void
    {
        $couponProduct = new CouponProduct;
        $couponProduct->coupon_id = $coupon->id;
        $couponProduct->product_id = $product->id;
        $couponProduct->save();
    }

    private function attachCategoryRestriction( Coupon $coupon, int $categoryId ): void
    {
        $couponCategory = new CouponCategory;
        $couponCategory->coupon_id = $coupon->id;
        $couponCategory->category_id = $categoryId;
        $couponCategory->save();
    }

    private function makeProduct( int $productId, int $categoryId ): Product
    {
        $product = new Product;
        $product->id = $productId;
        $product->category_id = $categoryId;

        return $product;
    }
}
