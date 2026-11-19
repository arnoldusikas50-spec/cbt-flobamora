import './bootstrap';
import Alpine from 'alpinejs';

// Penyelarasan S6: Alpine dibundel lewat Vite (sebelumnya dari CDN)
// agar halaman ujian tidak bergantung jaringan luar saat hari-H.
window.Alpine = Alpine;
Alpine.start();
