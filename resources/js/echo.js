import Echo from 'laravel-echo';

import Pusher from 'pusher-js';
window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
    wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
    enabledTransports: ['ws', 'wss'],
});

// Penyelarasan S5: halaman monitoring (admin/pengawas) menandai dirinya
// dengan <body data-cbt-monitoring>. Sinyal aktivitas ujian diteruskan
// sebagai event DOM agar halaman menyegarkan statistik lewat endpoint
// /live-stats yang sudah ada — polling tetap menjadi fallback.
if (document.body?.dataset?.cbtMonitoring !== undefined) {
    window.Echo.private('cbt-monitoring').listen('.exam.activity', () => {
        document.dispatchEvent(new CustomEvent('cbt:exam-activity'));
    });
}
