<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof nsHttpClient === 'undefined') {
            return;
        }

        const sendTelemetry = (attempt) => {
            nsHttpClient.post('/api/system/telemetry').subscribe({
                next: () => {},
                error: (error) => {
                    const message = String((error && error.message) || '');
                    const unauthenticated = (error && error.status === 401) || /unauthenticated/i.test(message);

                    if (unauthenticated && attempt < 1) {
                        window.setTimeout(() => sendTelemetry(attempt + 1), 400);
                    }
                }
            });
        };

        const start = () => sendTelemetry(0);

        if (typeof nsHttpClient.get === 'function') {
            nsHttpClient.get('/sanctum/csrf-cookie').subscribe({
                next: start,
                error: start,
            });
            return;
        }

        start();
    });
</script>