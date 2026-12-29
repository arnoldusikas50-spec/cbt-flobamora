import './bootstrap';
import Alpine from 'alpinejs';

// Penyelarasan S6: Alpine dibundel lewat Vite (sebelumnya dari CDN)
// agar halaman ujian tidak bergantung jaringan luar saat hari-H.
window.Alpine = Alpine;

/*
 * x-focus-trap: jepit fokus keyboard di dalam dialog yang sedang terbuka dan
 * kembalikan fokus ke pemicu saat dialog ditutup. Plugin @alpinejs/focus tidak
 * dipakai agar tidak menambah dependensi; kebutuhan aplikasi hanya Tab/Shift+Tab.
 */
Alpine.directive('focus-trap', (el) => {
    const selector = [
        'a[href]',
        'button:not([disabled])',
        'textarea:not([disabled])',
        'input:not([disabled]):not([type="hidden"])',
        'select:not([disabled])',
        '[tabindex]:not([tabindex="-1"])',
    ].join(',');

    const focusables = () => Array.from(el.querySelectorAll(selector))
        .filter((node) => node.offsetParent !== null);

    let lastFocused = null;

    el.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') return;

        const items = focusables();
        if (items.length === 0) {
            event.preventDefault();
            return;
        }

        const first = items[0];
        const last = items[items.length - 1];
        const active = document.activeElement;

        if (event.shiftKey && (active === first || !el.contains(active))) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && (active === last || !el.contains(active))) {
            event.preventDefault();
            first.focus();
        }
    });

    // x-show hanya mengubah style.display, jadi perubahan itulah yang dipantau
    // untuk memindahkan fokus saat dialog dibuka dan memulihkannya saat ditutup.
    const observer = new MutationObserver(() => {
        const open = el.offsetParent !== null;

        if (open && !el.contains(document.activeElement)) {
            lastFocused = document.activeElement;
            (focusables()[0] ?? el).focus();
        } else if (!open && lastFocused && document.contains(lastFocused)) {
            lastFocused.focus();
            lastFocused = null;
        }
    });

    observer.observe(el, { attributes: true, attributeFilter: ['style', 'class'] });
});

// Mulai setelah semua modul halaman (Vite) selesai dieksekusi, supaya komponen
// x-data yang memakai fungsi dari modul halaman menemukan globalnya.
if (document.readyState === 'complete') {
    Alpine.start();
} else {
    window.addEventListener('DOMContentLoaded', () => Alpine.start(), { once: true });
}
