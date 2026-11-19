// Mengompilasi (tidak menjalankan) blok <script> inline yang dikirim sebuah halaman Blade,
// lalu melaporkan SyntaxError per blok. Dipakai tests/Feature/InlineScriptParseGuardTest.php.
const fs = require('fs');
const vm = require('vm');

const blok = JSON.parse(fs.readFileSync(process.argv[2], 'utf8'));
const cacat = [];

blok.forEach((sumber, indeks) => {
    try {
        new vm.Script(sumber, { filename: 'blok-' + indeks + '.js' });
    } catch (kesalahan) {
        cacat.push({ i: indeks, pesan: String(kesalahan.message).split('\n')[0] });
    }
});

process.stdout.write(JSON.stringify(cacat));
