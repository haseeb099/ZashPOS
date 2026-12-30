<?php

use App\Services\Options;
use App\Classes\Output;
use App\Classes\Hook;
use Illuminate\Support\Facades\Cookie;

$options            =   app()->make( Options::class );

$authentication     =   [
    'token'         =>  Cookie::get( 'ns_token' ),
    'csrf'          =>  csrf_token()
];

$json               =   [
    'ns_currency_symbol'                =>  $options->get( 'ns_currency_symbol', '$' ),
    'ns_currency_iso'                   =>  $options->get( 'ns_currency_iso', 'USD' ),
    'ns_currency_position'              =>  $options->get( 'ns_currency_position', 'before' ),
    'ns_currency_thousand_separator'    =>  $options->get( 'ns_currency_thousand_separator', ',' ),
    'ns_currency_decimal_separator'     =>  $options->get( 'ns_currency_decimal_separator', '.' ),
    'ns_currency_precision'             =>  $options->get( 'ns_currency_precision', '0' ),
    'ns_currency_prefered'              =>  $options->get( 'ns_currency_prefered', 'iso' ),
];
?>
<script type="text/javascript">
ns.currency         =   <?php echo json_encode( $json );?>;
ns.authentication   =   <?php echo json_encode( $authentication );?>;
ns.base_url         =   '{{ url( "/" ) }}';
ns.current_route    =   {!! json_encode( request()->route()?->getName() ?? '' ) !!};
</script>
@if( config( 'broadcasting.default' ) === 'reverb' )
<script>
document.addEventListener( 'DOMContentLoaded', () => {
    /**
     * We'll start the Echo configuration
     * from here as on the bundled file, it stores envronment details.
     */
    window.Echo = new EchoClass({
        broadcaster: 'reverb',
        key: @json( config( 'broadcasting.connections.reverb.key' ) ),
        wsHost: @json( config( 'broadcasting.connections.reverb.client.host', config( 'broadcasting.connections.reverb.options.host' ) ) ),
        wsPort: @json( config( 'broadcasting.connections.reverb.client.port', config( 'broadcasting.connections.reverb.options.port' ) ) ),
        wssPort: @json( config( 'broadcasting.connections.reverb.client.port', config( 'broadcasting.connections.reverb.options.port' ) ) ),
        forceTLS: @json( (bool) config( 'broadcasting.connections.reverb.client.useTLS', config( 'broadcasting.connections.reverb.options.useTLS', true ) ) ),
        enabledTransports: ['ws', 'wss'],
    });
});
</script>
@endif
@vite([ 'resources/ts/bootstrap.ts' ])
@include( 'layout._footer-injection' )
@yield( 'layout.dashboard.footer.inject' )
@vite([ 'resources/ts/app-init.ts' ])
@vite([ 'resources/ts/app.ts' ])
@vite([ 'resources/ts/guide.ts' ])