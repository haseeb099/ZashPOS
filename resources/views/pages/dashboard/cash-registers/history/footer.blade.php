@php
    $historyRegister = request()->route( 'register' );
    $historyRegisterId = is_object( $historyRegister ) ? ( $historyRegister->id ?? null ) : $historyRegister;
@endphp
@if ( ! empty( $historyRegisterId ) )
<p class="px-4 py-3">
    <a class="underline font-semibold" href="{{ ns()->url( '/dashboard/cash-registers/z-report/' . $historyRegisterId ) }}">{{ __( 'Z-Report' ) }}</a>
</p>
@endif
<script type="module">
nsEvent.subject().subscribe( event => {
    if ( event.identifier === 'ns-table-row-action' && event.value.action.identifier === 'view-details' ) {
        Popup.show( nsAlertPopup, {
            title: __( 'Transaction Details' ),
            message: event.value.row.description || __( 'No description provided.' ),
        });
    }
});
</script>