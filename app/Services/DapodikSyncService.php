<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\DapodikLog;
use App\Models\DapodikSetting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Teacher;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class DapodikSyncService
{
    /**
     * Entitas yang benar-benar ditarik dari Web Service Dapodik.
     *
     * Urutan pada "all" penting: rombel harus tersinkron lebih dulu agar
     * peserta didik bisa ditautkan ke kelasnya, dan mapel dibaca dari respons
     * rombel yang sama.
     */
    private const ENTITIES = [
        'gtk' => ['endpoint' => 'getGtk', 'label' => 'GTK'],
        'rombonganbelajar' => ['endpoint' => 'getRombonganBelajar', 'label' => 'Rombongan Belajar'],
        'matapelajaran' => ['endpoint' => 'getRombonganBelajar', 'label' => 'Mata Pelajaran'],
        'pesertadidik' => ['endpoint' => 'getPesertaDidik', 'label' => 'Peserta Didik'],
    ];

    /**
     * Batas baris per endpoint Web Service (safety untuk data besar).
     */
    private const MAX_SYNC_ROWS = 5000;

    /**
     * Apakah fetchRows terakhir menghasilkan baris di bawah kap (truncated).
     */
    private bool $lastTruncated = false;

    /**
     * Cache respons per endpoint selama satu proses sync, agar "all" tidak
     * menarik getRombonganBelajar dua kali (rombel + pembelajaran).
     *
     * @var array<string, array<int, mixed>>
     */
    private array $rowCache = [];

    /**
     * Alias nama entitas dari UI, CLI, dan warisan CI4.
     * Kunci di sini sudah dinormalisasi: huruf kecil tanpa pemisah.
     */
    private const ALIASES = [
        'all' => 'all',
        'semua' => 'all',
        'gtk' => 'gtk',
        'guru' => 'gtk',
        'ptk' => 'gtk',
        'pesertadidik' => 'pesertadidik',
        'siswa' => 'pesertadidik',
        'rombonganbelajar' => 'rombonganbelajar',
        'rombel' => 'rombonganbelajar',
        'kelas' => 'rombonganbelajar',
        'matapelajaran' => 'matapelajaran',
        'mapel' => 'matapelajaran',
    ];

    /**
     * Test connection to Dapodik Web Service.
     */
    public function testConnection(string $serverUrl, string $npsn, string $token): array
    {
        $cleanUrl = rtrim($serverUrl, '/');

        try {
            $response = Http::timeout(8)
                ->withToken($token)
                ->acceptJson()
                ->get("{$cleanUrl}/WebService/getSekolah", ['npsn' => $npsn]);

            if ($response->successful()) {
                try {
                    $payload = $this->decodePayload($response, 'getSekolah');

                    return [
                        'status' => true,
                        'message' => 'Koneksi ke server Web Service Dapodik berhasil (HTTP 200 OK).',
                        'data' => $payload,
                    ];
                } catch (Throwable $e) {
                    return ['status' => false, 'message' => $e->getMessage()];
                }
            }

            return [
                'status' => false,
                'message' => "Server merespons kode HTTP {$response->status()}: ".$this->shortMessage((string) $response->body()),
            ];
        } catch (Throwable $e) {
            return [
                'status' => false,
                'message' => "Gagal terhubung ke {$cleanUrl}: ".$this->shortMessage($e->getMessage()),
            ];
        }
    }

    /**
     * Get statistics of Dapodik linkage across master tables.
     *
     * Guru dan peserta didik memakai kolom `dapodik_id` (kolom yang sama yang
     * dipakai filter direktori master). Rombel dan mapel tidak punya kolom itu,
     * jadi keterkaitannya disimpan di `sync_uuid`.
     */
    public function getSyncStats(): array
    {
        return [
            'total_guru' => Teacher::count(),
            'guru_dapo' => Teacher::whereNotNull('dapodik_id')->where('dapodik_id', '!=', '')->count(),
            'total_siswa' => Student::count(),
            'siswa_dapo' => Student::whereNotNull('dapodik_id')->where('dapodik_id', '!=', '')->count(),
            'total_kelas' => Classroom::count(),
            'kelas_dapo' => Classroom::whereNotNull('sync_uuid')->where('sync_uuid', '!=', '')->count(),
            'total_mapel' => Subject::count(),
            'mapel_dapo' => Subject::whereNotNull('sync_uuid')->where('sync_uuid', '!=', '')->count(),
        ];
    }

    /**
     * Run synchronization for the requested entity.
     *
     * Tidak ada lagi mode simulasi: bila konfigurasi belum lengkap atau server
     * menolak permintaan, hasilnya dilaporkan gagal dan tercatat di dapodik_logs.
     */
    public function sync(string $entity, DapodikSetting $setting, ?int $userId = null): array
    {
        $this->rowCache = [];
        $this->lastTruncated = false;
        $entities = $this->resolveEntities($entity);

        if ($entities === []) {
            return $this->failedRun(
                $entity,
                "Entitas '{$entity}' tidak dikenal. Gunakan: all, gtk, peserta_didik, atau rombongan_belajar.",
                $userId
            );
        }

        if (! $setting->is_active) {
            return $this->failedRun(
                $entity,
                'Integrasi Dapodik masih nonaktif — aktifkan modul sebelum menjalankan sinkronisasi.',
                $userId
            );
        }

        $configurationError = $this->configurationError($setting);
        if ($configurationError !== null) {
            return $this->failedRun($entity, $configurationError, $userId);
        }

        $processed = 0;
        $added = 0;
        $updated = 0;
        $skipped = 0;
        $succeeded = 0;
        $failures = [];

        foreach ($entities as $key) {
            $label = self::ENTITIES[$key]['label'];

            try {
                $counts = $this->syncEntity($key, $setting);

                $processed += $counts['processed'];
                $added += $counts['added'];
                $updated += $counts['updated'];
                $skipped += $counts['skipped'];
                $succeeded++;

                DapodikLog::create([
                    'entity' => $key,
                    'method' => 'api',
                    'status' => 'sukses',
                    'processed_count' => $counts['processed'],
                    'added_count' => $counts['added'],
                    'updated_count' => $counts['updated'],
                    'note' => $this->syncNote($label, $setting, $counts),
                    'user_id' => $userId,
                ]);
            } catch (Throwable $e) {
                $message = $this->shortMessage($e->getMessage());
                $failures[] = "{$label}: {$message}";

                DapodikLog::create([
                    'entity' => $key,
                    'method' => 'api',
                    'status' => 'gagal',
                    'processed_count' => 0,
                    'added_count' => 0,
                    'updated_count' => 0,
                    'note' => 'Gagal sinkronisasi '.$label.': '.$message,
                    'user_id' => $userId,
                ]);
            }
        }

        if ($succeeded > 0) {
            $setting->forceFill(['last_sync_at' => Carbon::now()])->save();
        }

        $status = $failures === [];

        if ($succeeded === 0) {
            $message = 'Sinkronisasi gagal — '.implode(' | ', $failures);
        } else {
            $label = count($entities) === 1 ? self::ENTITIES[$entities[0]]['label'] : 'semua entitas';
            $message = sprintf(
                'Sinkronisasi %s selesai — %d diproses, %d baru, %d diperbarui, %d dilewati.',
                $label,
                $processed,
                $added,
                $updated,
                $skipped
            );

            if ($failures !== []) {
                $message .= ' Sebagian gagal: '.implode(' | ', $failures);
            }
        }

        if ($this->lastTruncated) {
            $message .= ' — Batas tepi baris Dapodik pada '.self::MAX_SYNC_ROWS.' baris, sebagian baris tak terproses.';
        }

        return [
            'status' => $status,
            'message' => $message,
            'processed' => $processed,
            'added' => $added,
            'updated' => $updated,
            'skipped' => $skipped,
        ];
    }

    /**
     * Apakah respons endpoint terakhir di-truncate karena batas MAX_SYNC_ROWS.
     */
    public function lastTruncatedRows(): bool
    {
        return $this->lastTruncated;
    }

    /**
     * Sinkron guru tertentu (ptk_id) — per-ID dari layar guru/direktori guru.
     *
     * guru dicari di baris fetchRows('gtk'); baris lokal dicocokkan, diperbarui
     * bila sama, dibuat bila belum ada — tanpa sinkronisasi seluruh entitas.
     */
    public function syncGuruById(string $dapodikId, DapodikSetting $setting, ?int $userId = null): array
    {
        $dapodikId = trim($dapodikId);

        if ($dapodikId === '') {
            return $this->failedRun('gtk', 'ID guru tidak boleh kosong.', $userId);
        }

        if (! $setting->is_active) {
            return $this->failedRun('gtk', 'Integrasi Dapodik masih nonaktif — aktifkan modul sebelum menjalankan sinkronisasi.', $userId);
        }

        $configurationError = $this->configurationError($setting);
        if ($configurationError !== null) {
            return $this->failedRun('gtk', $configurationError, $userId);
        }

        $rows = $this->fetchRows($setting, 'gtk');
        $match = $this->findRowByDapodikId($rows, $dapodikId, ['ptk_id', 'ptk_terdaftar_id']);

        if ($match === null) {
            return $this->failedRun('gtk', "Guru '{$dapodikId}' tidak ditemukan di Dapodik.", $userId);
        }

        $outcome = DB::transaction(fn () => $this->upsertTeacher($match));
        $counts = $this->countsFromOutcome($outcome);

        DapodikLog::create([
            'entity' => 'gtk',
            'method' => 'api',
            'status' => 'sukses',
            'processed_count' => $counts['processed'],
            'added_count' => $counts['added'],
            'updated_count' => $counts['updated'],
            'note' => $this->syncNote('GTK', $setting, $counts),
            'user_id' => $userId,
        ]);

        return [
            'status' => $outcome !== 'skipped',
            'message' => "Sinkronisasi guru '{$dapodikId}' selesai.",
            ...$counts,
        ];
    }

    /**
     * Sinkron peserta didik tertentu (peserta_didik_id) — per-ID dari layar siswa.
     *
     * peserta didik dicari di baris fetchRows('pesertadidik'); baris lokal
     * dicocokkan, diperbarui bila sama, dibuat bila belum ada.
     */
    public function syncSiswaById(string $dapodikId, DapodikSetting $setting, ?int $userId = null): array
    {
        $dapodikId = trim($dapodikId);

        if ($dapodikId === '') {
            return $this->failedRun('pesertadidik', 'ID peserta didik tidak boleh kosong.', $userId);
        }

        if (! $setting->is_active) {
            return $this->failedRun('pesertadidik', 'Integrasi Dapodik masih nonaktif — aktifkan modul sebelum menjalankan sinkronisasi.', $userId);
        }

        $configurationError = $this->configurationError($setting);
        if ($configurationError !== null) {
            return $this->failedRun('pesertadidik', $configurationError, $userId);
        }

        $rows = $this->fetchRows($setting, 'pesertadidik');
        $match = $this->findRowByDapodikId($rows, $dapodikId, ['peserta_didik_id']);

        if ($match === null) {
            return $this->failedRun('pesertadidik', "Peserta didik '{$dapodikId}' tidak ditemukan di Dapodik.", $userId);
        }

        $outcome = DB::transaction(fn () => $this->upsertStudent($match));
        $counts = $this->countsFromOutcome($outcome);

        DapodikLog::create([
            'entity' => 'pesertadidik',
            'method' => 'api',
            'status' => 'sukses',
            'processed_count' => $counts['processed'],
            'added_count' => $counts['added'],
            'updated_count' => $counts['updated'],
            'note' => $this->syncNote('Peserta Didik', $setting, $counts),
            'user_id' => $userId,
        ]);

        return [
            'status' => $outcome !== 'skipped',
            'message' => "Sinkronisasi peserta didik '{$dapodikId}' selesai.",
            ...$counts,
        ];
    }

    /**
     * Cari baris dalam respons Web Service berdasarkan ID Dapodik.
     *
     * Cocokkan pada kunci identitas (<$fields>, mis. ptk_id) lalu kunci alternatif
     * sync_uuid. Baris tidak-array diabaikan (miris fetchRows di-upsert).
     *
     * @param  array<int, array<string, mixed>>  $rows     Baris dari fetchRows.
     * @param  string  $dapodikId                          ID Dapodik yang dicari.
     * @param  array<int, string>  $fields                  Kunci identitas baris.
     * @return ?array<string, mixed>                        Baris cocok bila ada.
     */
    private function findRowByDapodikId(array $rows, string $dapodikId, array $fields): ?array
    {
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $normalized = $this->normalizeRow($row);

            foreach ($fields as $field) {
                if ($this->pick($normalized, [$field]) === $dapodikId) {
                    return $row;
                }
            }

            if ($this->pick($normalized, ['sync_uuid']) === $dapodikId) {
                return $row;
            }
        }

        return null;
    }

    /**
     * Konversi outcome upsert ('added'/'updated'/'skipped') menjadi counts sync.
     *
     * @return array{processed: int, added: int, updated: int, skipped: int}
     */
    private function countsFromOutcome(string $outcome): array
    {
        return [
            'processed' => 1,
            'added' => $outcome === 'added' ? 1 : 0,
            'updated' => $outcome === 'updated' ? 1 : 0,
            'skipped' => $outcome === 'skipped' ? 1 : 0,
        ];
    }

    /**
     * Normalisasi nama entitas menjadi kunci internal.
     */
    private function resolveEntities(string $entity): array
    {
        $normalized = preg_replace('/[^a-z0-9]/', '', strtolower($entity)) ?? '';
        $key = self::ALIASES[$normalized] ?? null;

        if ($key === null) {
            return [];
        }

        return $key === 'all' ? array_keys(self::ENTITIES) : [$key];
    }

    /**
     * Validasi konfigurasi minimum sebelum memanggil server Dapodik.
     */
    private function configurationError(DapodikSetting $setting): ?string
    {
        if (blank($setting->server_url)) {
            return 'URL server Web Service Dapodik belum diisi — sinkronisasi dibatalkan.';
        }

        if (! filter_var($setting->server_url, FILTER_VALIDATE_URL)) {
            return 'URL server Web Service Dapodik tidak valid — sinkronisasi dibatalkan.';
        }

        if (blank($setting->npsn)) {
            return 'NPSN sekolah belum diisi — sinkronisasi dibatalkan.';
        }

        if (blank($setting->secret_token)) {
            return 'Token Web Service Dapodik belum diisi — buat token aplikasi di menu Pengaturan Dapodik. Sinkronisasi dibatalkan.';
        }

        return null;
    }

    /**
     * Tarik satu entitas lalu upsert seluruh barisnya dalam satu transaksi.
     */
    private function syncEntity(string $key, DapodikSetting $setting): array
    {
        // Mata pelajaran tidak punya endpoint sendiri di Web Service Dapodik:
        // daftar mapel yang benar-benar diajarkan ada di dalam baris rombel.
        if ($key === 'matapelajaran') {
            $rows = $this->fetchRows($setting, 'rombonganbelajar');

            return DB::transaction(fn () => $this->syncSubjectsFromRombel($rows));
        }

        $rows = $this->fetchRows($setting, $key);

        $counts = [
            'processed' => count($rows),
            'added' => 0,
            'updated' => 0,
            'skipped' => 0,
        ];

        DB::transaction(function () use ($key, $rows, &$counts) {
            foreach ($rows as $raw) {
                $outcome = is_array($raw)
                    ? match ($key) {
                        'gtk' => $this->upsertTeacher($raw),
                        'pesertadidik' => $this->upsertStudent($raw),
                        'rombonganbelajar' => $this->upsertClassroom($raw),
                        default => 'skipped',
                    }
                : 'skipped';

                $counts[$outcome]++;
            }
        });

        return $counts;
    }

    /**
     * Ambil baris dari endpoint Web Service Dapodik.
     */
    private function fetchRows(DapodikSetting $setting, string $key): array
    {
        if (isset($this->rowCache[$key])) {
            return $this->rowCache[$key];
        }

        $endpoint = self::ENTITIES[$key]['endpoint'];
        $url = rtrim((string) $setting->server_url, '/').'/WebService/'.$endpoint;

        $query = ['npsn' => $setting->npsn];

        if ($key === 'rombonganbelajar' && filled($setting->semester_id)) {
            $query['semester_id'] = $setting->semester_id;
        }

        $response = Http::timeout(30)
            ->withToken((string) $setting->secret_token)
            ->acceptJson()
            ->get($url, $query);

        if (! $response->successful()) {
            throw new RuntimeException(
                "Dapodik menolak permintaan {$endpoint} (HTTP {$response->status()}: ".$this->shortMessage((string) $response->body()).')'
            );
        }

        $payload = $this->decodePayload($response, $endpoint);

        $rows = $payload['rows'] ?? $payload['data'] ?? (array_is_list($payload) ? $payload : []);

        if (! is_array($rows)) {
            throw new RuntimeException("Respons {$endpoint} dari Dapodik tidak memuat daftar baris (rows).");
        }

        $rows = array_values($rows);

        if (count($rows) > self::MAX_SYNC_ROWS) {
            $this->lastTruncated = true;
            $rows = array_slice($rows, 0, self::MAX_SYNC_ROWS);
        } else {
            $this->lastTruncated = false;
        }

        return $this->rowCache[$key] = $rows;
    }

    /**
     * Dekode payload dari respons WS Dapodik, toleran terhadap body yang
     * berisi header-text HTTP error sebelum JSON (WS Dapodik kadang menjawab
     * HTTP 200 dengan body "HTTP/1.0 403 Forbidden..." + JSON di dalamnya).
     *
     * @return array<string, mixed>
     */
    private function decodePayload($response, string $endpoint): array
    {
        $payload = $response->json();

        if ($payload === null) {
            $payload = $this->decodeEmbeddedJson((string) $response->body());
        }

        if (! is_array($payload)) {
            throw new RuntimeException(
                "Respons {$endpoint} dari Dapodik bukan JSON yang dapat dibaca"
                .' (HTTP '.$response->status().': '.$this->shortMessage((string) $response->body()).').'
            );
        }

        // WS Dapodik mungkin mengembalikan {success:false,...} bahkan di HTTP 200.
        if (($payload['success'] ?? null) === false || ($payload['status'] ?? null) === false) {
            throw new RuntimeException($this->errorMessage($payload));
        }

        return $payload;
    }

    /**
     * Coba dekode JSON dari awal body; jika gagal, cari `{` pertama lalu decode
     * sampai objek JSON (handles body yang di-prefix header text HTTP).
     */
    private function decodeEmbeddedJson(string $body): ?array
    {
        $payload = json_decode($body, true);
        if (is_array($payload)) {
            return $payload;
        }

        $idx = strpos($body, '{');
        if ($idx === false) {
            return null;
        }

        $candidate = json_decode(substr($body, $idx), true);

        return is_array($candidate) ? $candidate : null;
    }

    /**
     * Pesan error dari payload WS: ambil `message`, fallback pesan generik.
     */
    private function errorMessage(array $payload): string
    {
        $message = trim((string) ($payload['message'] ?? ''));

        return $message !== '' ? $message : 'Respons dari Web Service Dapodik GAGAL.';
    }

    /**
     * Upsert mapel yang diajarkan, diambil dari larik `pembelajaran` tiap rombel.
     *
     * Satu mapel biasanya muncul di beberapa rombel; identitasnya tetap
     * mata_pelajaran_id sehingga hanya dihitung dan disimpan sekali.
     */
    private function syncSubjectsFromRombel(array $rombelRows): array
    {
        $counts = [
            'processed' => 0,
            'added' => 0,
            'updated' => 0,
            'skipped' => 0,
        ];

        $seen = [];
        $foundPembelajaranKey = false;

        foreach ($rombelRows as $rombel) {
            if (! is_array($rombel)) {
                $counts['processed']++;
                $counts['skipped']++;

                continue;
            }

            foreach ($this->pembelajaranRows($rombel, $foundPembelajaranKey) as $raw) {
                if (! is_array($raw)) {
                    $counts['processed']++;
                    $counts['skipped']++;

                    continue;
                }

                $subjectId = $this->pick($this->normalizeRow($raw), ['mata_pelajaran_id', 'mapel_id', 'id_mapel']);

                if ($subjectId === null) {
                    $counts['processed']++;
                    $counts['skipped']++;

                    continue;
                }

                if (isset($seen[$subjectId])) {
                    continue;
                }

                $seen[$subjectId] = true;
                $counts['processed']++;
                $counts[$this->upsertSubject($raw)]++;
            }
        }

        // Rombel ada tetapi tidak satu pun membawa kunci pembelajaran: server
        // Dapodik ini tidak menyertakan data mapel, jadi jangan mengaku sukses
        // dengan angka nol.
        if ($rombelRows !== [] && ! $foundPembelajaranKey) {
            throw new RuntimeException(
                'Respons getRombonganBelajar tidak memuat data pembelajaran. Sinkronisasi mapel memerlukan Dapodik yang menyertakan pembelajaran pada rombel.'
            );
        }

        // Rombel dan mapel sudah tersimpan, jadi relasi guru di pembelajaran
        // sekarang bisa ditautkan ke ID lokal tanpa menggandakan data.
        $this->syncTeacherAssignments($rombelRows);

        return $counts;
    }

    /**
     * Isi penugasan mapel/kelas dan wali kelas guru dari relasi pembelajaran
     * yang sudah ikut ditarik bersama rombel.
     *
     * Penugasan lokal yang tidak disebut Dapodik dipertahankan; hanya mapel
     * yang dikirim Dapodik yang kelasnya disegarkan, sehingga data manual
     * seperti ekstrakurikuler tidak hilang.
     */
    private function syncTeacherAssignments(array $rombelRows): void
    {
        $wali = [];
        $perGuru = [];

        foreach ($rombelRows as $rombel) {
            if (! is_array($rombel)) {
                continue;
            }

            $row = $this->normalizeRow($rombel);
            $rombelId = $this->pick($row, ['rombongan_belajar_id']);

            if ($rombelId === null) {
                continue;
            }

            $waliId = $this->pick($row, ['ptk_id']);

            if ($waliId !== null) {
                $wali[$waliId] = $rombelId;
            }

            $foundPembelajaranKey = false;

            foreach ($this->pembelajaranRows($rombel, $foundPembelajaranKey) as $pembelajaran) {
                if (! is_array($pembelajaran)) {
                    continue;
                }

                $mapelRow = $this->normalizeRow($pembelajaran);
                $guruId = $this->pick($mapelRow, ['ptk_id', 'ptk_terdaftar_id']);
                $mapelId = $this->pick($mapelRow, ['mata_pelajaran_id', 'mapel_id', 'id_mapel']);

                if ($guruId === null || $mapelId === null) {
                    continue;
                }

                $nama = $this->pick($mapelRow, ['nama_mata_pelajaran', 'nama_mapel', 'nama']);

                if ($nama !== null) {
                    $perGuru[$guruId][$mapelId]['nama'] = $this->text($nama);
                }

                $perGuru[$guruId][$mapelId]['rombel'][$rombelId] = true;
            }
        }

        if ($wali === [] && $perGuru === []) {
            return;
        }

        $guruIds = array_values(array_unique(array_merge(array_keys($wali), array_keys($perGuru))));
        $teachers = Teacher::whereIn('dapodik_id', $guruIds)->get()->keyBy('dapodik_id');

        if ($teachers->isEmpty()) {
            return;
        }

        $rombelIds = array_values($wali);
        $mapelIds = [];

        foreach ($perGuru as $mapel) {
            foreach ($mapel as $mapelId => $info) {
                $mapelIds[] = $mapelId;

                foreach (array_keys($info['rombel'] ?? []) as $rombelId) {
                    $rombelIds[] = $rombelId;
                }
            }
        }

        $classrooms = Classroom::whereIn('sync_uuid', array_values(array_unique($rombelIds)))
            ->get()
            ->keyBy('sync_uuid');

        $subjects = Subject::whereIn('sync_uuid', array_values(array_unique($mapelIds)))
            ->get()
            ->keyBy('sync_uuid');

        foreach ($guruIds as $guruId) {
            $teacher = $teachers->get($guruId);

            if (! $teacher) {
                continue;
            }

            $assignments = $teacher->assignments ?? [];
            $mapelKelas = collect($assignments['mapel_kelas'] ?? []);
            $berubah = false;

            foreach ($perGuru[$guruId] ?? [] as $mapelId => $info) {
                $subject = $subjects->get($mapelId);

                if (! $subject) {
                    continue;
                }

                // Simpan nama seperti penugasan manual/CI4, sekaligus ID lokal
                // agar layar baca bisa menampilkan nama tanpa kehilangan tautan.
                $kelas = [];

                foreach (array_keys($info['rombel'] ?? []) as $rombelId) {
                    $classroom = $classrooms->get($rombelId);

                    if ($classroom !== null) {
                        $kelas[(int) $classroom->id] = $classroom->name;
                    }
                }

                if ($kelas === []) {
                    continue;
                }

                $mapelKelas = $mapelKelas
                    ->reject(fn ($entry) => (int) ($entry['id_mapel'] ?? 0) === (int) $subject->id)
                    ->push([
                        'id_mapel' => (int) $subject->id,
                        'nama_mapel' => $info['nama'] ?? $subject->name,
                        'kelas' => array_values($kelas),
                        'kelas_id' => array_map('intval', array_keys($kelas)),
                        'kelas_mapel' => array_map(
                            static fn (int $id, string $nama) => ['kelas' => $nama, 'kelas_id' => $id],
                            array_keys($kelas),
                            array_values($kelas)
                        ),
                    ]);

                $berubah = true;
            }

            if ($berubah) {
                $teacher->assignments = [
                    'mapel_kelas' => $mapelKelas->values()->all(),
                    'ekstra_kelas' => $assignments['ekstra_kelas'] ?? [],
                ];
            }

            $waliRombel = $wali[$guruId] ?? null;

            if ($waliRombel !== null) {
                $classroom = $classrooms->get($waliRombel);

                if ($classroom !== null) {
                    $teacher->classroom_id = (int) $classroom->id;
                }
            }

            if ($teacher->isDirty()) {
                $teacher->save();
            }
        }
    }

    /**
     * Ambil larik pembelajaran dari satu baris rombel tanpa bergantung pada
     * kapitalisasi kunci. `$foundKey` menandai kunci itu benar-benar ada.
     */
    private function pembelajaranRows(array $rombel, bool &$foundKey): array
    {
        foreach ($rombel as $key => $value) {
            if (strtoupper(trim((string) $key)) !== 'PEMBELAJARAN') {
                continue;
            }

            $foundKey = true;

            return is_array($value) ? $value : [];
        }

        return [];
    }

    /**
     * Upsert satu mata pelajaran ke tabel subjects.
     */
    private function upsertSubject(array $raw): string
    {
        $row = $this->normalizeRow($raw);
        $dapodikId = $this->pick($row, ['mata_pelajaran_id', 'mapel_id', 'id_mapel']);
        $name = $this->pick($row, ['nama_mata_pelajaran', 'nama_mapel', 'nama']);
        $preferredCode = $this->text($this->pick($row, ['kode_mata_pelajaran', 'kode_mapel', 'kode']), 50);

        if ($dapodikId === null || $name === null) {
            return 'skipped';
        }

        $subject = Subject::withTrashed()->where('sync_uuid', $dapodikId)->first();

        // Mapel hasil migrasi lokal belum punya sync_uuid; adopsi baris itu
        // bila kodenya sama agar tidak membuat duplikat bernama sama.
        if ($subject === null && $preferredCode !== null) {
            $candidate = Subject::withTrashed()->where('code', $preferredCode)->first();

            if ($candidate !== null && blank($candidate->sync_uuid)) {
                $subject = $candidate;
            }
        }

        $isNew = $subject === null;
        $subject ??= new Subject;

        $subject->fill(array_filter([
            'name' => $this->text($name),
            'short_name' => $preferredCode,
            'code' => $this->subjectCode($preferredCode, $dapodikId, $subject->exists ? $subject->id : null, $subject->code),
            'sync_uuid' => $dapodikId,
        ], static fn ($value) => $value !== null));

        if ($subject->trashed()) {
            $subject->restore();
        }

        $subject->save();

        return $isNew ? 'added' : 'updated';
    }

    /**
     * Pilih kode mapel yang belum dipakai baris lain (kolom `code` unik).
     */
    private function subjectCode(?string $preferred, string $dapodikId, ?int $ignoreId, ?string $current): string
    {
        foreach ([$preferred, $current] as $candidate) {
            $candidate = $candidate !== null ? trim($candidate) : '';

            if ($candidate === '') {
                continue;
            }

            $candidate = mb_substr($candidate, 0, 50);
            $taken = Subject::withTrashed()
                ->where('code', $candidate)
                ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists();

            if (! $taken) {
                return $candidate;
            }
        }

        $base = 'DAPO-'.$dapodikId;
        $code = mb_substr($base, 0, 50);
        $suffix = 2;

        while (Subject::withTrashed()->where('code', $code)->exists()) {
            $tail = '-'.$suffix++;
            $code = mb_substr($base, 0, 50 - mb_strlen($tail)).$tail;
        }

        return $code;
    }

    /**
     * Upsert GTK ke tabel teachers.
     */
    private function upsertTeacher(array $raw): string
    {
        $row = $this->normalizeRow($raw);
        $dapodikId = $this->pick($row, ['ptk_id', 'ptk_terdaftar_id']);
        $name = $this->pick($row, ['nama']);

        if ($dapodikId === null || $name === null) {
            return 'skipped';
        }

        $teacher = $this->teacherForSync($row, $dapodikId, $name);
        $isNew = ! $teacher->exists;

        $teacher->fill(array_filter([
            'name' => $this->text($name),
            'nip' => $this->text($this->pick($row, ['nip']), 50),
            'nuptk' => $this->text($this->pick($row, ['nuptk']), 30),
            'nik' => $this->text($this->pick($row, ['nik']), 30),
            'gender' => $this->gender($this->pick($row, ['jenis_kelamin'])),
            'religion' => $this->text($this->pick($row, ['agama_id_str', 'agama'])),
            'level' => $this->text($this->pick($row, ['jabatan_ptk_id_str', 'jenis_ptk_id_str']), 50),
            'birth_place' => $this->text($this->pick($row, ['tempat_lahir']), 100),
            'birth_date' => $this->dateValue($this->pick($row, ['tanggal_lahir'])),
            'address' => $this->text($this->pick($row, ['alamat_jalan', 'alamat'])),
            'district' => $this->text($this->pick($row, ['kecamatan']), 100),
            'city' => $this->text($this->pick($row, ['kabupaten_kota', 'kabupaten', 'kota']), 100),
            'province' => $this->text($this->pick($row, ['provinsi', 'propinsi']), 100),
            'postal_code' => $this->text($this->pick($row, ['kode_pos']), 10),
            'phone' => $this->text($this->pick($row, ['nomor_telepon_seluler', 'nomor_telepon_rumah', 'no_hp', 'telepon']), 25),
            'email' => $this->text($this->pick($row, ['email', 'surel'])),
            'dapodik_id' => $dapodikId,
            'sync_uuid' => $dapodikId,
        ], static fn ($value) => $value !== null));

        if ($teacher->trashed()) {
            $teacher->restore();
        }

        $teacher->save();

        return $isNew ? 'added' : 'updated';
    }

    /**
     * Cari baris guru lokal yang sudah ada sebelum membuat baris baru.
     *
     * Data master lama/CI4 tidak selalu punya `dapodik_id`. Tanpa pencocokan
     * NIP/NUPTK/NIK, sync akan membuat guru kembar setiap kali dijalankan.
     */
    private function teacherForSync(array $row, string $dapodikId, ?string $name): Teacher
    {
        $teacher = Teacher::withTrashed()->where('dapodik_id', $dapodikId)->first();

        if ($teacher !== null) {
            return $teacher;
        }

        // Sync versi lama sempat menyimpan sync_uuid tanpa dapodik_id.
        $teacher = Teacher::withTrashed()
            ->whereNull('dapodik_id')
            ->where('sync_uuid', $dapodikId)
            ->orderByRaw('CASE WHEN user_id IS NULL THEN 1 ELSE 0 END')
            ->orderBy('id')
            ->first();

        if ($teacher !== null) {
            return $teacher;
        }

        foreach (['nuptk' => 30, 'nik' => 30, 'nip' => 50] as $column => $limit) {
            $value = $this->text($this->pick($row, [$column]), $limit);

            if ($value === null || ($column === 'nip' && str_starts_with(mb_strtoupper($value), 'TMP_'))) {
                continue;
            }

            $teacher = Teacher::withTrashed()
                ->whereNull('dapodik_id')
                ->where($column, $value)
                ->orderByRaw('CASE WHEN user_id IS NULL THEN 1 ELSE 0 END')
                ->orderBy('id')
                ->first();

            if ($teacher !== null) {
                return $teacher;
            }
        }

        // Nama hanya dipakai bila benar-benar tunggal, agar dua orang berbeda
        // dengan nama sama tidak digabung secara keliru. Gelar seperti
        // ", S.Pd." diabaikan agar baris master lama tetap diadopsi.
        $nameKey = $this->personNameKey($name);

        if ($nameKey !== '') {
            $matches = Teacher::withTrashed()
                ->whereNull('dapodik_id')
                ->whereRaw('LOWER(TRIM(name)) LIKE ?', [$nameKey.'%'])
                ->orderByRaw('CASE WHEN user_id IS NULL THEN 1 ELSE 0 END')
                ->orderBy('id')
                ->get()
                ->filter(fn (Teacher $teacher) => $this->personNameKey($teacher->name) === $nameKey)
                ->values();

            if ($matches->count() === 1) {
                return $matches->first();
            }
        }

        return new Teacher(['dapodik_id' => $dapodikId]);
    }

    /**
     * Kunci nama orang tanpa gelar/akademik dan tanda baca.
     */
    private function personNameKey(?string $name): string
    {
        $name = trim((string) $name);

        if ($name === '') {
            return '';
        }

        $base = preg_split('/\s*,\s*/', $name)[0] ?? $name;
        $base = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $base) ?? $base;

        return mb_strtolower(preg_replace('/\s+/', ' ', trim($base)) ?? '');
    }

    /**
     * Cari baris siswa lokal yang sudah ada sebelum membuat baris baru.
     */
    private function studentForSync(array $row, string $dapodikId, ?string $name): Student
    {
        $student = Student::withTrashed()->where('dapodik_id', $dapodikId)->first();

        if ($student !== null) {
            return $student;
        }

        $student = Student::withTrashed()
            ->whereNull('dapodik_id')
            ->where('sync_uuid', $dapodikId)
            ->orderByRaw('CASE WHEN user_id IS NULL THEN 1 ELSE 0 END')
            ->orderBy('id')
            ->first();

        if ($student !== null) {
            return $student;
        }

        foreach (['nisn' => 30, 'nik' => 30, 'nis' => 30] as $column => $limit) {
            $value = $this->text($this->pick($row, [$column]), $limit);

            if ($value === null) {
                continue;
            }

            $student = Student::withTrashed()
                ->whereNull('dapodik_id')
                ->where($column, $value)
                ->orderByRaw('CASE WHEN user_id IS NULL THEN 1 ELSE 0 END')
                ->orderBy('id')
                ->first();

            if ($student !== null) {
                return $student;
            }
        }

        if ($name !== null) {
            $matches = Student::withTrashed()
                ->whereNull('dapodik_id')
                ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($name))])
                ->orderByRaw('CASE WHEN user_id IS NULL THEN 1 ELSE 0 END')
                ->orderBy('id')
                ->limit(2)
                ->get();

            if ($matches->count() === 1) {
                return $matches->first();
            }
        }

        return new Student(['dapodik_id' => $dapodikId]);
    }

    /**
     * Upsert peserta didik ke tabel students.
     */
    private function upsertStudent(array $raw): string
    {
        $row = $this->normalizeRow($raw);
        $dapodikId = $this->pick($row, ['peserta_didik_id']);
        $name = $this->pick($row, ['nama']);

        if ($dapodikId === null || $name === null) {
            return 'skipped';
        }

        $student = $this->studentForSync($row, $dapodikId, $name);
        $isNew = ! $student->exists;
        $childOrder = $this->pick($row, ['anak_keberapa']);

        $values = array_filter([
            'name' => $this->text($name),
            'nis' => $this->text($this->pick($row, ['nipd', 'nis']), 30),
            'nisn' => $this->text($this->pick($row, ['nisn']), 30),
            'nik' => $this->text($this->pick($row, ['nik']), 30),
            'gender' => $this->gender($this->pick($row, ['jenis_kelamin'])),
            'religion' => $this->text($this->pick($row, ['agama_id_str', 'agama']), 30),
            'birth_place' => $this->text($this->pick($row, ['tempat_lahir']), 100),
            'birth_date' => $this->dateValue($this->pick($row, ['tanggal_lahir'])),
            'address' => $this->text($this->pick($row, ['alamat_jalan', 'alamat'])),
            'rt' => $this->text($this->pick($row, ['rt']), 10),
            'rw' => $this->text($this->pick($row, ['rw']), 10),
            'village' => $this->text($this->pick($row, ['desa_kelurahan', 'kelurahan', 'desa']), 100),
            'district' => $this->text($this->pick($row, ['kecamatan']), 100),
            'city' => $this->text($this->pick($row, ['kabupaten_kota', 'kabupaten', 'kota']), 100),
            'province' => $this->text($this->pick($row, ['provinsi', 'propinsi']), 100),
            'postal_code' => $this->text($this->pick($row, ['kode_pos']), 10),
            'phone' => $this->text($this->pick($row, ['nomor_telepon_seluler', 'nomor_telepon_rumah', 'no_hp', 'telepon']), 25),
            'entry_year' => $this->text($this->dateValue($this->pick($row, ['tanggal_masuk_sekolah'])), 20),
            'previous_school' => $this->text($this->pick($row, ['sekolah_asal']), 100),
            'child_order' => is_numeric($childOrder) ? (int) $childOrder : null,
            'father_name' => $this->text($this->pick($row, ['nama_ayah']), 100),
            'father_job' => $this->text($this->pick($row, ['pekerjaan_ayah_id_str', 'pekerjaan_ayah']), 100),
            'father_phone' => $this->text($this->pick($row, ['nomor_telepon_ayah']), 25),
            'father_address' => $this->text($this->pick($row, ['alamat_ayah'])),
            'father_education' => $this->text($this->pick($row, ['pendidikan_ayah_id_str', 'pendidikan_ayah']), 50),
            'mother_name' => $this->text($this->pick($row, ['nama_ibu']), 100),
            'mother_job' => $this->text($this->pick($row, ['pekerjaan_ibu_id_str', 'pekerjaan_ibu']), 100),
            'mother_phone' => $this->text($this->pick($row, ['nomor_telepon_ibu']), 25),
            'mother_address' => $this->text($this->pick($row, ['alamat_ibu'])),
            'mother_education' => $this->text($this->pick($row, ['pendidikan_ibu_id_str', 'pendidikan_ibu']), 50),
            'guardian_name' => $this->text($this->pick($row, ['nama_wali']), 100),
            'guardian_job' => $this->text($this->pick($row, ['pekerjaan_wali_id_str', 'pekerjaan_wali']), 100),
            'guardian_phone' => $this->text($this->pick($row, ['nomor_telepon_wali']), 25),
            'guardian_address' => $this->text($this->pick($row, ['alamat_wali'])),
            'guardian_education' => $this->text($this->pick($row, ['pendidikan_wali_id_str', 'pendidikan_wali']), 50),
            'initial_class' => $this->text($this->pick($row, ['nama_rombel']), 50),
            'dapodik_id' => $dapodikId,
            'sync_uuid' => $dapodikId,
        ], static fn ($value) => $value !== null);

        // Tautkan ke rombel lokal bila rombel tersebut sudah tersinkron.
        $rombelId = $this->pick($row, ['rombongan_belajar_id']);
        if ($rombelId !== null) {
            $classroomId = Classroom::where('sync_uuid', $rombelId)->value('id');

            if ($classroomId !== null) {
                $values['classroom_id'] = $classroomId;
            }
        }

        $student->fill($values);

        if ($student->trashed()) {
            $student->restore();
        }

        $student->save();

        return $isNew ? 'added' : 'updated';
    }

    /**
     * Upsert rombongan belajar ke tabel classrooms.
     */
    private function upsertClassroom(array $raw): string
    {
        $row = $this->normalizeRow($raw);
        $rombelId = $this->pick($row, ['rombongan_belajar_id']);
        $name = $this->pick($row, ['nama']);

        if ($rombelId === null || $name === null) {
            return 'skipped';
        }

        $classroom = Classroom::withTrashed()->firstOrNew(['sync_uuid' => $rombelId]);
        $isNew = ! $classroom->exists;

        $level = $this->pick($row, ['tingkat_pendidikan_id', 'tingkat'])
            ?? $this->levelFromName($name)
            ?? '-';

        $classroom->fill(array_filter([
            'name' => $this->text($name, 50),
            'level' => $this->text($level, 10),
            'major' => $this->text($this->pick($row, ['jurusan', 'nama_jurusan', 'id_jurusan_str', 'bidang_studi']), 50),
        ], static fn ($value) => $value !== null));

        if ($classroom->trashed()) {
            $classroom->restore();
        }

        $classroom->save();

        return $isNew ? 'added' : 'updated';
    }

    /**
     * Catat kegagalan yang terjadi sebelum entitas mana pun diproses.
     */
    private function failedRun(string $entity, string $message, ?int $userId): array
    {
        $normalized = preg_replace('/[^a-z0-9]/', '', strtolower($entity)) ?? '';
        $logEntity = self::ALIASES[$normalized] ?? mb_substr($normalized !== '' ? $normalized : 'unknown', 0, 30);

        DapodikLog::create([
            'entity' => $logEntity,
            'method' => 'api',
            'status' => 'gagal',
            'processed_count' => 0,
            'added_count' => 0,
            'updated_count' => 0,
            'note' => $message,
            'user_id' => $userId,
        ]);

        return [
            'status' => false,
            'message' => $message,
            'processed' => 0,
            'added' => 0,
            'updated' => 0,
            'skipped' => 0,
        ];
    }

    private function syncNote(string $label, DapodikSetting $setting, array $counts): string
    {
        return sprintf(
            '%s dari %s: %d baris, %d baru, %d diperbarui, %d dilewati (tanpa ID/nama).',
            $label,
            rtrim((string) $setting->server_url, '/'),
            $counts['processed'],
            $counts['added'],
            $counts['updated'],
            $counts['skipped']
        );
    }

    /**
     * Ubah kunci baris Dapodik menjadi huruf besar agar pencarian tidak
     * bergantung pada kapitalisasi server (Dapodik sendiri memakai huruf kecil).
     */
    private function normalizeRow(array $row): array
    {
        $normalized = [];

        foreach ($row as $key => $value) {
            if (is_scalar($value) || $value === null) {
                $normalized[strtoupper(trim((string) $key))] = is_string($value) ? trim($value) : $value;
            }
        }

        return $normalized;
    }

    /**
     * Ambil nilai pertama yang terisi dari daftar kunci alternatif.
     */
    private function pick(array $row, array $keys): ?string
    {
        foreach ($keys as $key) {
            $value = $row[strtoupper($key)] ?? null;

            if (is_scalar($value) && trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return null;
    }

    private function text(?string $value, int $limit = 255): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : mb_substr($value, 0, $limit);
    }

    private function gender(?string $value): ?string
    {
        $first = strtoupper(substr(trim((string) $value), 0, 1));

        return in_array($first, ['L', 'P'], true) ? $first : null;
    }

    private function dateValue(?string $value): ?string
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Tebak tingkat dari nama rombel (mis. "XII RPL 1") bila Dapodik tidak
     * mengirim tingkat_pendidikan_id.
     */
    private function levelFromName(string $name): ?string
    {
        if (preg_match('/^\s*(\d{1,2})\b/', $name, $matches) === 1) {
            return $matches[1];
        }

        $roman = ['XII' => '12', 'XI' => '11', 'X' => '10'];
        $upper = strtoupper(trim($name));

        foreach ($roman as $prefix => $level) {
            if (str_starts_with($upper, $prefix.' ')) {
                return $level;
            }
        }

        return null;
    }

    /**
     * Ringkas pesan error agar muat di kolom log dan tidak membocorkan
     * seluruh respons server.
     */
    private function shortMessage(string $message): string
    {
        $message = trim(preg_replace('/\s+/', ' ', $message) ?? '');

        return mb_strlen($message) > 300 ? mb_substr($message, 0, 297).'...' : $message;
    }
}
