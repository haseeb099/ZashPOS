<?php

namespace Tests;

use App\Services\CoreService;
use App\Services\Options;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    private int|string|float|null $currencyPrecisionBeforePin = null;

    /**
     * Force a currency precision for this test and drop any CoreService
     * that already captured the previous value.
     */
    protected function pinCurrencyPrecision( int $precision ): void
    {
        $options = app( Options::class );

        if ( $this->currencyPrecisionBeforePin === null ) {
            $current = $options->get( 'ns_currency_precision' );
            $this->currencyPrecisionBeforePin = $current === null || $current === '' ? 5 : $current;
        }

        $options->set( 'ns_currency_precision', $precision );
        $this->forgetPinnedCurrencyServices();
    }

    /**
     * Put back the precision that was stored before pinCurrencyPrecision().
     */
    protected function restoreCurrencyPrecision(): void
    {
        if ( $this->currencyPrecisionBeforePin === null ) {
            return;
        }

        app( Options::class )->set( 'ns_currency_precision', $this->currencyPrecisionBeforePin );
        $this->currencyPrecisionBeforePin = null;
        $this->forgetPinnedCurrencyServices();
    }

    private function forgetPinnedCurrencyServices(): void
    {
        if ( app()->resolved( CoreService::class ) ) {
            app()->forgetInstance( CoreService::class );
        }
    }
}
