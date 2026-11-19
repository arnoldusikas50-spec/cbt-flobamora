/*
 * Unduh naskah bank soal sebagai .docx.
 *
 * Butuh docx_7.1.10.js, html-docx.js, dan FileSaver.min.js yang sudah dimuat
 * lebih dulu (kedua view pemanggil melakukannya). Data diambil dari route
 * detail-json supaya naskah selalu sama dengan isi bank, bukan salinan DOM.
 */
(function () {
    'use strict';

    if (typeof window.exportBankSoalToWord === 'function') {
        return;
    }

    var sibuk = false;

    function esc(nilai) {
        return String(nilai === null || nilai === undefined ? '' : nilai)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function isiSoal(html) {
        return String(html === null || html === undefined ? '' : html)
            .replace(/<script\b[\s\S]*?<\/script>/gi, '')
            .replace(/<style\b[\s\S]*?<\/style>/gi, '');
    }

    function baseUrl() {
        return String(window.BASE_URL || '').replace(/\/+$/, '');
    }

    function namaBerkas(bank) {
        var bersih = (bank.bank_kode || bank.code || 'bank-soal') + '-' + (bank.nama_mapel || 'naskah');
        bersih = bersih.replace(/[\\/:*?"<>|]+/g, '-').replace(/\s+/g, '-').replace(/-+/g, '-');
        return bersih.replace(/^-|-$/g, '') + '.docx';
    }

    function huruf(indeks) {
        return String.fromCharCode(65 + indeks);
    }

    function opsiSoal(soal) {
        var hasil = [];
        ['a', 'b', 'c', 'd', 'e'].forEach(function (kunci, indeks) {
            var teks = soal['opsi_' + kunci];
            if (teks === null || teks === undefined || String(teks).trim() === '') {
                return;
            }
            hasil.push('<p class="opsi"><b>' + huruf(indeks) + '.</b> ' + isiSoal(teks) + '</p>');
        });
        return hasil.join('');
    }

    function matriksJodohkan(soal) {
        var kunci = soal.answer_key;
        var baris = kunci && Array.isArray(kunci.jawaban) ? kunci.jawaban : null;
        if (!baris || baris.length < 2) {
            return '';
        }

        var html = '<table class="jodoh"><tr><th>&nbsp;</th>';
        baris[0].slice(1).forEach(function (judul) {
            html += '<th>' + esc(judul) + '</th>';
        });
        html += '</tr>';

        baris.slice(1).forEach(function (kolom) {
            html += '<tr><td><b>' + esc(kolom[0]) + '</b></td>';
            kolom.slice(1).forEach(function (nilai) {
                html += '<td style="text-align:center">' + (String(nilai) === '1' ? '&#10003;' : '') + '</td>';
            });
            html += '</tr>';
        });

        return html + '</table>';
    }

    function kunciTeks(soal) {
        var jenis = String(soal.question_type || '').toLowerCase();
        var kunci = soal.jawaban;
        if (kunci === null || kunci === undefined || kunci === '') {
            kunci = soal.answer_key;
        }

        if (jenis === 'jodohkan') {
            var baris = kunci && Array.isArray(kunci.jawaban) ? kunci.jawaban : null;
            if (!baris || baris.length < 2) {
                return '-';
            }
            var pasangan = [];
            baris.slice(1).forEach(function (kolom) {
                var kolomBenar = -1;
                kolom.slice(1).forEach(function (nilai, indeks) {
                    if (String(nilai) === '1') {
                        kolomBenar = indeks + 1;
                    }
                });
                if (kolomBenar > 0 && baris[0][kolomBenar] !== undefined) {
                    pasangan.push(esc(kolom[0]) + ' &rarr; ' + esc(baris[0][kolomBenar]));
                }
            });
            return pasangan.length ? pasangan.join('<br>') : '-';
        }

        if (Array.isArray(kunci)) {
            var bagian = kunci.map(function (nilai) {
                if (nilai && typeof nilai === 'object') {
                    return esc(nilai.teks || nilai.text || JSON.stringify(nilai));
                }
                var teks = String(nilai === null || nilai === undefined ? '' : nilai);
                return teks.length === 1 && /[a-eA-E]/.test(teks) ? teks.toUpperCase() : esc(teks);
            }).filter(function (nilai) { return nilai !== ''; });
            return bagian.length ? bagian.join(', ') : '-';
        }

        if (kunci && typeof kunci === 'object') {
            return esc(kunci.teks || kunci.text || JSON.stringify(kunci));
        }

        var teksKunci = String(kunci === null || kunci === undefined ? '' : kunci);
        if (/^[a-eA-E]$/.test(teksKunci)) {
            return teksKunci.toUpperCase();
        }

        return teksKunci === '' ? '-' : esc(teksKunci);
    }

    function labelJenis(soal) {
        var peta = {
            pg: 'Pilihan Ganda',
            pgk: 'Pilihan Ganda Kompleks',
            pgkk: 'Benar / Salah',
            jodohkan: 'Menjodohkan',
            isian: 'Isian Singkat',
            esai: 'Uraian'
        };
        return peta[String(soal.question_type || '').toLowerCase()] || 'Soal';
    }

    function susunNaskah(data) {
        var bank = data.bank || {};
        var setting = data.setting || {};
        var tp = data.tp || {};
        var smt = data.smt || {};

        var html = '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' +
            esc(bank.bank_kode || 'Bank Soal') + '</title><style>' +
            'body{font-family:"Times New Roman",serif;font-size:11pt;color:#000}' +
            'h1,h2{text-align:center;margin:0 0 4pt}' +
            'h1{font-size:14pt}h2{font-size:12pt}' +
            'table.identitas{width:100%;border-collapse:collapse;margin:12pt 0}' +
            'table.identitas td{padding:2pt 4pt;vertical-align:top;font-size:10.5pt}' +
            'table.identitas td.label{width:130pt;font-weight:bold}' +
            'p{margin:0 0 6pt}' +
            'p.nomor{margin-top:12pt;font-weight:bold}' +
            'p.opsi{margin:0 0 3pt 18pt}' +
            'table.jodoh{border-collapse:collapse;margin:6pt 0 6pt 18pt}' +
            'table.jodoh th,table.jodoh td{border:1px solid #000;padding:3pt 6pt;font-size:10pt}' +
            'hr{border:0;border-top:1px solid #000;margin:12pt 0}' +
            '.kunci li{margin-bottom:4pt}' +
            '</style></head><body>';

        html += '<h1>' + esc(setting.school_name || 'NASKAH SOAL') + '</h1>';
        html += '<h2>NASKAH SOAL</h2><hr>';

        html += '<table class="identitas">' +
            '<tr><td class="label">Mata Pelajaran</td><td>: ' + esc(bank.nama_mapel || '-') + '</td>' +
            '<td class="label">Kode Bank</td><td>: ' + esc(bank.bank_kode || bank.code || '-') + '</td></tr>' +
            '<tr><td class="label">Guru Penyusun</td><td>: ' + esc(bank.nama_guru || '-') + '</td>' +
            '<td class="label">Tingkat</td><td>: ' + esc(bank.level || bank.bank_level || '-') + '</td></tr>' +
            '<tr><td class="label">Tahun Pelajaran</td><td>: ' + esc(tp.tahun || '-') + '</td>' +
            '<td class="label">Semester</td><td>: ' + esc(smt.nama_smt || '-') + '</td></tr>' +
            '<tr><td class="label">Alokasi Waktu</td><td>: ' + esc(bank.alokasi_waktu || bank.duration || '-') + ' menit</td>' +
            '<td class="label">KKM</td><td>: ' + esc(bank.kkm || '-') + '</td></tr>' +
            '</table><hr>';

        (data.soals || []).forEach(function (soal) {
            html += '<p class="nomor">' + esc(soal.nomor_soal) + '. <span style="font-weight:normal;font-style:italic">(' +
                labelJenis(soal) + ' &middot; bobot ' + esc(soal.bobot) + ')</span></p>';
            html += '<div class="pertanyaan">' + isiSoal(soal.soal) + '</div>';
            html += opsiSoal(soal);
            html += matriksJodohkan(soal);
        });

        var kunci = (data.soals || []).map(function (soal) {
            return '<li><b>' + esc(soal.nomor_soal) + '.</b> ' + kunciTeks(soal) + '</li>';
        }).join('');

        html += '<hr><h2>KUNCI JAWABAN</h2><ol class="kunci" style="padding-left:18pt">' + kunci + '</ol>';
        html += '</body></html>';

        return html;
    }

    function pesanGagal(pesan) {
        if (typeof window.Swal !== 'undefined' && window.Swal && typeof window.Swal.fire === 'function') {
            window.Swal.fire({ icon: 'error', title: 'Gagal membuat Word', text: pesan });
        } else {
            window.alert('Gagal membuat Word: ' + pesan);
        }
    }

    window.exportBankSoalToWord = function (bankId) {
        if (sibuk) {
            return;
        }
        if (typeof window.htmlDocx === 'undefined' || !window.htmlDocx ||
            typeof window.htmlDocx.asBlob !== 'function' ||
            typeof window.saveAs !== 'function') {
            pesanGagal('Pustaka pembuat Word tidak termuat. Muat ulang halaman lalu coba lagi.');
            return;
        }

        sibuk = true;
        var url = baseUrl() + '/cbt/question-banks/' + encodeURIComponent(bankId) + '/detail-json';

        window.fetch(url, {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            if (!res.ok) {
                throw new Error('Server mengembalikan status ' + res.status + '.');
            }
            return res.json();
        }).then(function (data) {
            if (!data || data.success !== true) {
                throw new Error('Data bank soal tidak lengkap.');
            }
            var blob = window.htmlDocx.asBlob(susunNaskah(data), {
                orientation: 'portrait',
                margins: { top: 720, right: 720, bottom: 720, left: 720, header: 360, footer: 360, gutter: 0 }
            });
            window.saveAs(blob, namaBerkas(data.bank || {}));
        }).catch(function (err) {
            pesanGagal(err && err.message ? err.message : 'Terjadi kesalahan tak terduga.');
        }).then(function () {
            sibuk = false;
        });
    };
})();
