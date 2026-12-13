<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof nsHttpClient !== 'undefined') {
            nsHttpClient.post('/api/system/telemetry').subscribe({
                next: (response) => {
                    console.log('Telemetry sent successfully.');
                },
                error: () => {
                    // Telemetry is optional. A failed request must not surface as a console error on every page.
                }
            });
        }
    });
</script>