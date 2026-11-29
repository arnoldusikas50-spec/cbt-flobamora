/*
 * Menyalin ynex-theme.manual.css -> ynex-theme.css (sumber yang diedit tangan).
 *
 * Dulu skrip ini juga merakit backend.css (backend-base.css + backend-custom.css
 * + stub `.token{}`). Ketiganya sudah dipensiunkan: reboot & komponen yang masih
 * dipakai pindah ke resources/css/admin.css (sumber Tailwind), jadi backend.css
 * tidak lagi dimuat layout mana pun.
 *
 * Jalankan: npm run build:css
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const cssDir = path.join(root, 'public/assets/app/css');

fs.writeFileSync(
    path.join(cssDir, 'ynex-theme.css'),
    fs.readFileSync(path.join(cssDir, 'ynex-theme.manual.css'), 'utf8')
);
console.log('ynex-theme.css synced');
