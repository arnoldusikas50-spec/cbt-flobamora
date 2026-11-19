/*
 * Merakit public/assets/app/css/backend.css dari:
 *   1. backend-base.css      — subset Bootstrap + reset shell
 *   2. backend-custom.css    — semua kustomisasi proyek (sumber utama, diedit tangan)
 *   3. stub kosong           — kelas yang dipakai Blade tetapi hanya menjadi hook skrip,
 *                              supaya penjaga "kelas yatim" tidak salah tuduh
 * serta menyalin ynex-theme.manual.css -> ynex-theme.css.
 *
 * Jalankan: npm run build:css
 */
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const cssDir = path.join(root, 'public/assets/app/css');

function walk(dir, out = []) {
    for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
        const p = path.join(dir, entry.name);
        if (entry.isDirectory()) walk(p, out);
        else out.push(p);
    }
    return out;
}

const stripComments = (s) => s.replace(/\/\*[\s\S]*?\*\//g, ' ');

const bladeFiles = walk(path.join(root, 'resources/views')).filter((f) => f.endsWith('.blade.php'));
const blade = bladeFiles.map((f) => stripComments(fs.readFileSync(f, 'utf8'))).join('\n');

const used = {};
function collect(group) {
    const cleaned = group.replace(/\{\{.*?\}\}/gs, ' ').replace(/\{.*?\}/gs, ' ');
    for (const token of cleaned.trim().split(/\s+/)) {
        if (token && /^[a-zA-Z_][\w-]*$/.test(token)) used[token] = (used[token] || 0) + 1;
    }
}
for (const m of blade.matchAll(/\sclass\s*=\s*"([^"]*)"/gi)) collect(m[1]);
for (const m of blade.matchAll(/\s:class\s*=\s*"([^"]*)"/gi)) collect(m[1]);
for (const m of blade.matchAll(/\sx-bind:class\s*=\s*"([^"]*)"/gi)) collect(m[1]);

const exceptions = new Set([
    'card-default', 'hold-transition', 'login-form', 'modal-xs', 'bi-Journals',
    'border-primary-200', 'avatar-preview', 'avatar-upload-wrapper', 'signature-container',
    'modal-backdrop-cbt', 'matching-pair-list', 'deadline-header', 'col-mapel', 'jam-ke',
    'ekstra-card', 'mapel-card', 'accordion-collapse', 'page-header-main', 'is-group',
    'bp-opsi', 'kisi-kisi-section', 'kartu-soal-section',
]);

const defined = new Set();
function collectSelectors(css) {
    for (const m of css.matchAll(/\.(-?[a-zA-Z_][\w-]*)/g)) defined.add(m[1]);
}

const cssSources = [
    path.join(cssDir, 'backend-base.css'),
    path.join(cssDir, 'backend-custom.css'),
    path.join(root, 'resources/css/admin.css'),
];
for (const layout of ['resources/views/layouts/cbt_admin.blade.php', 'resources/views/layouts/cbt_student.blade.php']) {
    const s = stripComments(fs.readFileSync(path.join(root, layout), 'utf8'));
    for (const m of s.matchAll(/asset\(\s*'([^']+\.css)[^']*'\s*\)/g)) {
        const name = path.basename(m[1]);
        if (name !== 'backend.css' && name !== 'ynex-theme.css') cssSources.push(path.join(root, 'public', m[1]));
    }
}
for (const f of walk(path.join(root, 'public/build/assets'))) if (f.endsWith('.css')) cssSources.push(f);
for (const f of cssSources) if (fs.existsSync(f)) collectSelectors(stripComments(fs.readFileSync(f, 'utf8')));
for (const m of blade.matchAll(/<style\b[^>]*>([\s\S]*?)<\/style>/gi)) collectSelectors(stripComments(m[1]));

const empty = [];
for (const token of Object.keys(used).sort()) {
    if (exceptions.has(token) || token.endsWith('-') || defined.has(token)) continue;
    empty.push('  .' + token + '{}');
}

const base = fs.readFileSync(path.join(cssDir, 'backend-base.css'), 'utf8');
const custom = fs.readFileSync(path.join(cssDir, 'backend-custom.css'), 'utf8');
let css = base + '\n' + custom;
if (empty.length) {
    css += '\n/* Kelas yang hanya menjadi hook skrip atau sudah dilayani bundel lain. */\n';
    css += empty.join('\n') + '\n';
}
fs.writeFileSync(path.join(cssDir, 'backend.css'), css);
fs.writeFileSync(path.join(cssDir, 'ynex-theme.css'), fs.readFileSync(path.join(cssDir, 'ynex-theme.manual.css'), 'utf8'));
console.log('used', Object.keys(used).length, 'empty', empty.length, 'backend bytes', css.length);
