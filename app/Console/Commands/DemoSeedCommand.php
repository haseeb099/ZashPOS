<?php

namespace App\Console\Commands;

use App\Services\Helper;
use Database\Seeders\FirstCustomerDemoSeeder;
use Illuminate\Console\Command;

class DemoSeedCommand extends Command
{
    protected $signature = 'ns:demo';

    protected $description = 'Seed categories, a unit, a 10% tax group, products with stock, a customer, and a register.';

    public function handle(): int
    {
        if ( ! Helper::installed() ) {
            $this->error( __( 'ZashPOS is not installed. Run php artisan ns:setup first.' ) );

            return self::FAILURE;
        }

        $this->call( 'db:seed', [
            '--class' => FirstCustomerDemoSeeder::class,
            '--force' => true,
        ] );

        $this->info( __( 'Demo catalog is ready. Sign in with the administrator username from ns:setup.' ) );

        return self::SUCCESS;
    }
}
