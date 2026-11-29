/*
 * Subset font bootstrap-icons ke glyph yang benar-benar dipakai view/JS.
 * CSS dibiarkan utuh (kecil); font woff2/woff yang dipangkas.
 * Jalankan ulang setelah menambah ikon bi-* baru: node scripts/subset-bootstrap-icons.mjs
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import subsetFont from 'subset-font';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const cssPath = path.join(root, 'public/assets/plugins/bootstrap-icon/bootstrap-icons.css');
const fontDir = path.join(root, 'public/assets/plugins/bootstrap-icon/fonts');

function walk(dir, out = []) {
    for (const e of fs.readdirSync(dir, { withFileTypes: true })) {
        const p = path.join(dir, e.name);
        if (e.isDirectory()) walk(p, out);
        else if (/\.(blade\.php|js)$/.test(e.name)) out.push(p);
    }
    return out;
}

// 1. Kumpulkan nama bi-* yang dipakai
const used = new Set();
for (const f of walk(path.join(root, 'resources/views')).concat(walk(path.join(root, 'resources/js')))) {
    const s = fs.readFileSync(f, 'utf8');
    for (const m of s.matchAll(/\bbi-[a-z0-9-]+/g)) used.add(m[0]);
}
used.delete('bi-');

// 2. Peta nama -> codepoint dari bootstrap-icons.css
const css = fs.readFileSync(cssPath, 'utf8');
const codepoints = new Set();
const missing = [];
for (const name of used) {
    const esc = name.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const re = new RegExp('\\.' + esc + '::before\\s*\\{[^}]*content:\\s*"\\\\([0-9a-fA-F]+)"');
    const m = css.match(re);
    if (m) codepoints.add(parseInt(m[1], 16));
    else missing.push(name);
}
if (missing.length) console.log('glyph tidak dikenal (di-skip):', missing.join(', '));

// 3. Subset kedua format font
const text = [...codepoints].map((cp) => String.fromCodePoint(cp)).join('');
for (const file of ['bootstrap-icons.woff2', 'bootstrap-icons.woff']) {
    const buf = fs.readFileSync(path.join(fontDir, file));
    const out = await subsetFont(buf, text, { targetFormat: file.endsWith('woff2') ? 'woff2' : 'woff' });
    fs.writeFileSync(path.join(fontDir, file), out);
    console.log(file, buf.length, '->', out.length, 'bytes,', codepoints.size, 'glyph');
}
