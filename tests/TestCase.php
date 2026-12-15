<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // Penjaga keras sebelum aplikasi boot.
        //
        // Config yang ter-cache (bootstrap/cache/config.php) membuat Laravel
        // memakai isi cache dan MENGABAIKAN env dari phpunit.xml. Akibatnya
        // RefreshDatabase menjalankan migrate:fresh pada database yang tertulis
        // di cache — pernah menghapus seluruh data produksi karena .env menunjuk
        // MariaDB hosting. Jangan longgarkan penjaga ini.
        if (is_file(dirname(__DIR__).'/bootstrap/cache/config.php')) {
            throw new RuntimeException(
                'Hapus bootstrap/cache/config.php sebelum menjalankan tes: config ter-cache '
                .'menimpa koneksi sqlite :memory: dari phpunit.xml dan bisa menghapus data nyata.'
            );
        }

        parent::setUp();

        $default = (string) config('database.default');
        $database = (string) config("database.connections.{$default}.database");

        if ($default !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                "Tes menolak berjalan di koneksi {$default} ({$database}): "
                .'phpunit.xml harus memakai sqlite :memory:.'
            );
        }
    }
}
