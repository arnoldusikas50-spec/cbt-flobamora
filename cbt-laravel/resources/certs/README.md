# CA bundle

`cacert.pem` adalah bundle sertifikat root publik dari
<https://curl.se/ca/cacert.pem>. Berkas ini dipakai `config('cbt.http.ca_bundle')`
agar request HTTPS keluar tetap diverifikasi saat PHP tidak punya
`curl.cainfo`/`openssl.cafile` (umum di Windows).

Perbarui dengan:

```bash
curl -fsSL https://curl.se/ca/cacert.pem -o resources/certs/cacert.pem
```

Bila server sekolah memakai CA internal/privat, set `CBT_CA_BUNDLE` ke path
berkas CA tersebut, bukan mengganti bundle ini.
