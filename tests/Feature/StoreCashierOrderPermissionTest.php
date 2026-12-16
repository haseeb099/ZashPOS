<?php

namespace Tests\Feature;

use App\Classes\Cache;
use App\Models\Migration;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class StoreCashierOrderPermissionTest extends TestCase
{
    use DatabaseTransactions;

    private const PERMISSION = 'nexopos.read.orders';

    protected function setUp(): void
    {
        parent::setUp();

        Role::query()->firstOrCreate(
            [ 'namespace' => Role::STORECASHIER ],
            [
                'name' => 'Store Cashier',
                'description' => 'Has control over the sale process.',
            ]
        );

        Permission::query()->firstOrCreate(
            [ 'namespace' => self::PERMISSION ],
            [
                'name' => 'Read Orders',
                'description' => 'Let the user read orders.',
            ]
        );

        foreach ( [
            'nexopos.create.orders',
            'nexopos.update.orders',
            'nexopos.delete.orders',
            'nexopos.refund.orders',
            'read.dashboard',
        ] as $namespace ) {
            Permission::query()->firstOrCreate(
                [ 'namespace' => $namespace ],
                [ 'name' => $namespace, 'description' => $namespace ]
            );
        }
    }

    public function test_upgrade_grants_order_read_permission_idempotently(): void
    {
        $cashier = Role::namespace( Role::STORECASHIER );
        $permission = Permission::namespace( self::PERMISSION );
        $refund = Permission::namespace( 'nexopos.refund.orders' );

        $this->assertInstanceOf( Role::class, $cashier );
        $this->assertInstanceOf( Permission::class, $permission );

        RolePermission::query()
            ->where( 'role_id', $cashier->id )
            ->where( 'permission_id', $permission->id )
            ->delete();

        if ( $refund instanceof Permission ) {
            RolePermission::query()
                ->where( 'role_id', $cashier->id )
                ->where( 'permission_id', $refund->id )
                ->delete();
        }

        $migration = require base_path( 'database/migrations/update/2026_12_13_044400_grant_order_read_permission_to_store_cashier.php' );
        $migration->up();
        $migration->up();

        $this->assertSame( 1, RolePermission::query()
            ->where( 'role_id', $cashier->id )
            ->where( 'permission_id', $permission->id )
            ->count() );

        if ( $refund instanceof Permission ) {
            $this->assertFalse( $cashier->permissions()->where( 'namespace', 'nexopos.refund.orders' )->exists() );
        }
    }

    public function test_fresh_cashier_role_definition_grants_order_read_permission(): void
    {
        $cashier = Role::namespace( Role::STORECASHIER );
        $permission = Permission::namespace( self::PERMISSION );

        RolePermission::query()
            ->where( 'role_id', $cashier->id )
            ->where( 'permission_id', $permission->id )
            ->delete();

        require base_path( 'database/permissions/store-cashier-role.php' );

        $cashier = Role::namespace( Role::STORECASHIER );

        $this->assertTrue( $cashier->permissions()->where( 'namespace', self::PERMISSION )->exists() );
        $this->assertFalse( $cashier->permissions()->where( 'namespace', 'nexopos.delete.orders' )->exists() );
    }

    public function test_cashier_can_open_orders_and_receipt_pages_need_only_read(): void
    {
        if ( ! Migration::query()->where( 'migration', '2026_12_13_044400_grant_order_read_permission_to_store_cashier' )->exists() ) {
            $recorded = new Migration;
            $recorded->migration = '2026_12_13_044400_grant_order_read_permission_to_store_cashier';
            $recorded->type = 'update';
            $recorded->batch = 0;
            $recorded->save();
        }

        $cashier = Role::namespace( Role::STORECASHIER );
        $permission = Permission::namespace( self::PERMISSION );

        RolePermission::query()
            ->where( 'role_id', $cashier->id )
            ->where( 'permission_id', $permission->id )
            ->delete();

        $user = new User;
        $user->username = 'cashier-' . uniqid();
        $user->email = $user->username . '@example.test';
        $user->password = 'secret';
        $user->active = true;
        $user->save();
        $user->assignRole( Role::STORECASHIER );

        Cache::forget( 'ns-all-permissions-' . $user->id );

        $this->actingAs( $user )->get( '/dashboard/orders' )->assertForbidden();

        $migration = require base_path( 'database/migrations/update/2026_12_13_044400_grant_order_read_permission_to_store_cashier.php' );
        $migration->up();
        Cache::forget( 'ns-all-permissions-' . $user->id );

        $this->actingAs( $user )->get( '/dashboard/orders' )->assertSuccessful();

        $receipt = Route::getRoutes()->getByName( 'ns.dashboard.orders-receipt' );
        $refundReceipt = Route::getRoutes()->getByName( 'ns.dashboard.orders-refund-receipt' );
        $refund = Route::getRoutes()->getByName( 'ns.dashboard.orders-refund' ) ?? collect( Route::getRoutes()->getRoutes() )
            ->first( fn ( $route ) => in_array( 'POST', $route->methods(), true ) && str_ends_with( $route->uri(), 'orders/{order}/refund' ) );

        $this->assertNotNull( $receipt );
        $this->assertNotNull( $refundReceipt );
        $this->assertStringContainsString( 'nexopos.read.orders', implode( ',', $receipt->middleware() ) );
        $this->assertStringContainsString( 'nexopos.read.orders', implode( ',', $refundReceipt->middleware() ) );
        $this->assertNotNull( $refund );
        $this->assertStringContainsString( 'nexopos.refund.orders', implode( ',', $refund->middleware() ) );
        $this->assertStringNotContainsString( 'nexopos.read.orders', implode( ',', $refund->middleware() ) );
    }
}
