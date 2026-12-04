<?php

app('router')->setCompiledRoutes(
    array (
  'compiled' => 
  array (
    0 => false,
    1 => 
    array (
      '/horizon/api/stats' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.stats.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/horizon/api/workload' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.workload.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/horizon/api/masters' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.masters.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/horizon/api/monitoring' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.monitoring.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.monitoring.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/horizon/api/metrics/jobs' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.jobs-metrics.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/horizon/api/metrics/queues' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.queues-metrics.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/horizon/api/batches' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.jobs-batches.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/horizon/api/jobs/pending' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.pending-jobs.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/horizon/api/jobs/completed' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.completed-jobs.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/horizon/api/jobs/silenced' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.silenced-jobs.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/horizon/api/jobs/failed' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.failed-jobs.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/up' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::GRRLAZi795B0ppkA',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::ZNWdGIzp1OG5cMdx',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/login' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'login',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'generated::IGzukyyuRnuaoWrF',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/login/siswa' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'login.student',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/auth' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'login.admin',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'login.staff',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/admin/auth' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::suIATg8bM2Vi4bIM',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/admin/login' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::1x3LIQazbGn3fzT7',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/logout' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'logout',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/api/v1/auth/login' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'api.v1.auth.login',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/api/v1/auth/logout' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'api.v1.auth.logout',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/api/v1/auth/me' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'api.v1.auth.me',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/dashboard' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.generated::KohiL2SFndQlDIFi',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/bank-soal' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.bank_soal',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/jadwal' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.jadwal',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/jadwal/tambah' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.jadwal.create',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/pengawas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.pengawas',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/nilai' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.nilai',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/cetak' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cetak',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/cetak/kartu-peserta' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cetak.kartu_peserta',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/cetak/kartu-meja' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cetak.kartu_meja',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/cetak/absen-peserta' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cetak.absen_peserta',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/cetak/berita-acara' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cetak.berita_acara',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/cetak/pakta-integritas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cetak.pakta_integritas',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/cetak/kartu-pengawas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cetak.kartu_pengawas',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/cetak/pengawas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cetak.pengawas',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/cetak/siswa-data' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cetak.siswa_data',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/cetak/absen-data' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cetak.absen_data',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/cetak/berita-data' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cetak.berita_data',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/cetak/pengawas-data' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cetak.pengawas_data',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/cetak/jadwal-pengawas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cetak.jadwal_pengawas',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/cetak/save-kop' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cetak.save_kop',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/guru/list' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.list',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/guru/data' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.data',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/guru/template' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.template',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/guru/download-data' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.download_data',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/guru/import' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.import',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/guru/bulk-destroy' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.bulk_destroy',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/guru/save-mapel' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.save_mapel_alt',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/guru/save-signature' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.save_signature',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/guru/delete-signature' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.delete_signature',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/guru/assignment-source' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.assignment_source',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/guru' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/guru/create' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.create',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/siswa/list' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.siswa.list',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/siswa/template' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.siswa.template',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/siswa/import' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.siswa.import',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/siswa/bulk-action' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.siswa.bulk_action',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/siswa/edit-login' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.siswa.edit_login',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/siswa' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.siswa.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.siswa.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/siswa/create' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.siswa.create',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/jurusan/template' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.jurusan.template',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/jurusan/import' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.jurusan.import',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/jurusan' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.jurusan.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.jurusan.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/jurusan/create' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.jurusan.create',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/mapel/template' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.mapel.template',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/mapel/import' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.mapel.import',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/mapel' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.mapel.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.mapel.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/mapel/create' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.mapel.create',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/kelas/bulk-destroy' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.kelas.bulk_destroy',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/kelas/template' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.kelas.template',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/kelas/import' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.kelas.import',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/kelas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.kelas.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.kelas.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/kelas/create' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.kelas.create',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/tahun' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.tahun.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.tahun.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/master/tahun/create' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.tahun.create',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/exam/jenis' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.jenis.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.jenis.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/exam/jenis/create' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.jenis.create',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/exam/ruang' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.ruang.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.ruang.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/exam/ruang/create' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.ruang.create',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/exam/sesi' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.sesi.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.sesi.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/exam/sesi/create' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.sesi.create',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/exam/sesi-siswa' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.sesi_siswa.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.sesi_siswa.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/exam/sesi-siswa/inline-save' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.sesi_siswa.inline_save',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/exam/sesi-siswa/auto' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.sesi_siswa.auto',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/exam/pengawas-ruang' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.pengawas_ruang.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.pengawas_ruang.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/exam/alokasi-waktu' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.alokasi.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.alokasi.save',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/exam/nomor-peserta' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.nomor_peserta.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/exam/nomor-peserta/generate' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.nomor_peserta.generate',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/setting' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.setting.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.setting.update',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/setting/upload' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.setting.upload',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/setting/telegram/test' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.setting.telegram_test',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/setting/gemini/test' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.setting.gemini_test',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/backup' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.backup.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.backup.create',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/dapodik' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.dapodik.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/dapodik/settings' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.dapodik.save_settings',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/dapodik/test-connection' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.dapodik.test_connection',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/dapodik/sync' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.dapodik.sync',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/dapodik/logs' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.dapodik.logs.destroy',
          ),
          1 => NULL,
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/users/admin' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.admin.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.admin.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/users/guru' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.guru.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/users/guru/batch-activate' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.guru.batch_activate',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/users/siswa' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.siswa.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/users/siswa/batch-activate' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.siswa.batch_activate',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/users/siswa/batch-reset-login' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.siswa.batch_reset_login',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/users/panitia' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.panitia.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.panitia.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/datatahun' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.generated::HSfUvLmhDTb53DyF',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/useradmin' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.generated::5xSdR7YhAiXJ2AVa',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/userguru' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.generated::oEgDAL2n8xt445iO',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/usersiswa' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.generated::HvnZs2qpvXqS2F3R',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/userpanitia' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.generated::EsvHISMOVDKd6cs8',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/cleanup' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cleanup.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/cleanup/execute' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cleanup.execute',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/logs' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.logs.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/logs/get-log' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.logs.get_log',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/admin/logs/clear' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.logs.clear',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/pengumuman' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.pengumuman.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.pengumuman.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/pengumuman/getComments' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.pengumuman.getComments',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/pengumuman/search-users' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.pengumuman.search_users',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/pengumuman/komentar' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.pengumuman.komentar',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/pengumuman/balasan' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.pengumuman.balasan',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/pengumuman/toggleLike' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.pengumuman.toggleLike',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/status' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.status.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/status/data' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.status.data',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/status/tgl-jadwal' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.status.tgl_jadwal',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/status/jadwal-kelas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.status.jadwal_kelas',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/status/apply-action' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.status.apply_action',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/status/reset-login' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.status.reset_login',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/status/reset-waktu' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.status.reset_waktu',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/status/reset-timer' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.status.reset_timer',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/status/siswa-ujian' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.status.siswa_ujian',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/status/siswa-belum' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.status.siswa_belum',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/status/live-stats' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.status.live_stats',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/siswa' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.siswa.dashboard',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/siswa/jadwal' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.siswa.jadwal',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/siswa/nilai' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.siswa.nilai',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/konfirmasi/siapkan' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.prepare_konfirmasi',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/konfirmasi' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.view_konfirmasi_aktif',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/ujian' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.view_ujian_aktif',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/hasil' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.view_hasil_aktif',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/start' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.start',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/save-answer' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.save_answer',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/save-answers-batch' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.save_answers_batch',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/toggle-ragu' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.toggle_ragu',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/log-violation' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.log_violation',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/leavecbt' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.leavecbt',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/save-signature' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.save_signature',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/absensi' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.absensi',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/remedial/check' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.remedial.check',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/remedial/start' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.remedial.start',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/remedial/questions' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.remedial.questions',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/remedial/save-answer' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.remedial.save_answer',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/remedial/finish' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.remedial.finish',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/praktik-siswa' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik_siswa.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/praktik-siswa/mulai' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik_siswa.mulai',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/praktik-siswa/draft' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik_siswa.draft',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/praktik-siswa/berkas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik_siswa.berkas.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/praktik-siswa/aktivitas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik_siswa.aktivitas',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/profil' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.profil.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/profil/identitas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.profil.identitas',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/profil/akun' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.profil.akun',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/profil/foto' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.profil.foto.unggah',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.profil.foto.hapus',
          ),
          1 => NULL,
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/profil/tanda-tangan' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.profil.tanda_tangan',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/profil/kunci-gemini' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.profil.kunci_gemini',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/panduan/pengawas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.panduan.pengawas',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/siswa/akun' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.akun_siswa.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.akun_siswa.update',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/siswa/akun/profile' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.akun_siswa.update_profile',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/proctor/live-stats' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.proctor.live_stats',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/documents/kartu-peserta' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.kartu_peserta',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/documents/kartu-meja-peserta' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.kartu_meja_peserta',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/documents/pakta-diri' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.pakta_diri',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/documents/kartu-pengawas-pilih' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.kartu_pengawas_pilih',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/documents/jadwal-pengawas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.jadwal_pengawas',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/documents/referensi/kelas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.referensi.kelas',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/documents/referensi/siswa' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.referensi.siswa',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/laporan' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/laporan/harian' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.harian',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/laporan/harian/data' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.harian.data',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/laporan/harian/cetak' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.harian.cetak',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/laporan/referensi/jadwal' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.referensi.jadwal',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/laporan/referensi/roster' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.referensi.roster',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/laporan/unggah' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.upload',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/laporan/berita-acara' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.berita_acara.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/laporan/pakta-integritas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.pakta.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/question-banks' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/question-banks/create' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.create',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/question-banks/cleanup' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.cleanup',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/question-banks/cleanup/do' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.cleanup.do',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/question-banks/bulk-delete' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.bulk_delete',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/question-banks/restore' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.restore_backup',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/question-banks/save-soal-ajax' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.save_soal_ajax',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/question-banks/upload-image' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.upload_image',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/question-banks/upload-remote-image' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.upload_remote_image',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/quality' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/quality/summary' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.summary',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/quality/duplikasi' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.duplikasi',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/quality/national-report' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.national_report',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/quality/generate-report' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.generate_report',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/quality/suggest-revision' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.suggest_revision',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/quality/rehash-missing' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.rehash_missing',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/quality/capaian-pembelajaran' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.capaian.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.capaian.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/activation/siswa' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.activation.siswa_ruang',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/activation/activate' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.activation.activate',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/activation/session' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.activation.session',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/kartu-soal' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/kartu-soal/create' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.create',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/praktik' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/praktik/references' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.references',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/praktik/templates' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.templates.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.templates.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/praktik/templates/create' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.templates.create',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/praktik/templates/generate-ai' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.templates.generate_ai',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/schedules' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.schedules.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.schedules.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.store',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives/template' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.template',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives/export' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.export',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives/export-pdf' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.export_pdf',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives/alut-export' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.alut_export',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives/next-kode' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.next_kode',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives/cp-opsi' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.cp_opsi',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives/import' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.import',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives/batch' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.batch',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives/bulk-delete' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.bulk_destroy',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives/bulk-toggle' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.bulk_toggle',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives/copy-from' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.copy_from',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives/kktp' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.kktp',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives/generate-tp' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.generate_tp',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives/regenerate-tp' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.regenerate_tp',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives/alut' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.alut',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/learning-objectives/alut-apply' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.alut_apply',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/tujuan' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.legacy.',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/tujuan/template' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.legacy.generated::Qw7003VEfMwjXOA3',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/tujuan/download_template' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.legacy.generated::Ioe5FKfBtPppt7eD',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/tujuan/export' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.legacy.generated::KCKOUSogTAcWDWZU',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/tujuan/export_excel' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.legacy.generated::r242EtLAqcr28OdY',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/tujuan/get_next_kode' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.legacy.generated::iLkg9Yj8EWsYVaSG',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/tujuan/cp_opsi' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.legacy.generated::pANtPhHzMhV7rMk3',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/tujuan/create' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.legacy.generated::vxMMqkZEUU84V4Cd',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/tujuan/delete' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.legacy.generated::epwa6CiBt4uCCyZH',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/tujuan/toggleStatus' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.legacy.generated::180JA7jetmCXNUlp',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/tujuan/bulkToggleStatus' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.legacy.generated::FM4ZCKeYYLrf15dS',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/tujuan/duplicate' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.legacy.generated::x1V6Pnh3Zfnyh9ZE',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/tujuan/copy_from' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.legacy.generated::M5UNZfvJ9DaNsqvI',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/tujuan/import_excel' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.legacy.generated::iIk1qYwQEouUnjkt',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/nilai' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.nilai.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/nilai/proses' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.nilai.proses',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/nilai/saveProses' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.nilai.save_proses',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/nilai/sts' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.nilai.sts',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/nilai/saveSts' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.nilai.save_sts',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/nilai/akhir' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.nilai.akhir',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/nilai/saveAkhir' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.nilai.save_akhir',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/nilai/jadwal-cbt' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.nilai.jadwal_cbt',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/nilai/impor-cbt' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.nilai.impor_cbt',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/nilai/rekap' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.nilai.rekap',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/guru/nilai/rekap/csv' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.nilai.rekap_csv',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/grades/rekap/export' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.grades.rekap_export',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/validasi' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/save_jawaban' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.generated::VNb2QhTeqECYZwbR',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/toggle_ragu' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.generated::cr2e4vr7LUoarxSB',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/selesai_ujian' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.generated::HFDUVZEJZEZA1PT4',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/documents' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.index',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/documents/import' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.import',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/documents/export' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.export',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/documents/templates/upload' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.templates.upload',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/documents/templates/generate' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.templates.generate',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/pengumuman' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::E7kn6sESkMlbZrnD',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtpengumuman' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::xE8wSLLBRPJ7DJO8',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/guru/tujuan' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::XGoXavWvprWzSHcp',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/guru/tujuan/export' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::RmyZjqAEB8LnqjKy',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/guru/tujuan/export_excel' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::TEcaZYq0suwK7Ukg',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/guru/tujuan/download_template' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::NKKVP1y35EZMzLUL',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dashboard' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.dashboard',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/kpi' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'kpi',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dashboard/kpi' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::x7WLTHSaUMKNzO6D',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/kpi' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::sN5As1rsGwcIdz1Y',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::Oz65OHx5fK2FKVA7',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtsiswa' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::mieC2GVHbzrCFlJf',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtsiswa/cbt' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::ZSuXSKzy3T1uHqRm',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/siswa/profil' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::wxdUG1IlIfTbvwz9',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/siswa/profil' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::L1VqChF0phNPEcYA',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtbanksoal' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::OkSItfLqqgwh2KRK',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtbanksoal/addBank' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::bLpzZuayTZUuHe4g',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtbanksoal/get_detail' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::4CsYQenSYeXf2RXY',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtbanksoal/generate_ai' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::rN9zO3vntEEo3ufs',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtbanksoal/save_ai_generated' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::QXnqmZIhLf2UBWaZ',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtbanksoal/generate_similar_ai' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::MByl37C5ELkDcwQ4',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtbanksoal/api-sync-kartu' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::E5Cn5P6CgDvb4tYS',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtbanksoal/cleanup_images' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::8VVUSZRQdZFCrHtb',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtjadwal' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::h8tjIFz1hNG4HiDw',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtjadwal/aktifkan_jadwal' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbtjadwal.aktifkan',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtjadwal/deleteJadwal' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbtjadwal.delete',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
            'DELETE' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtjadwal/deleteAllJadwal' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbtjadwal.delete_all',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtpengawas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::Cp7XiSCOREEXRvkG',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtnilai' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::4zL82SObReCN9Seb',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtcetak' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::lp468RazDjJHWcSu',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtstatus' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::LYbUZQAL3pijqJyI',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtstatus/gettgljadwalujian' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::01QIuY2Y2trnsaRy',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtstatus/getstatussiswa' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::Udbmk0ryS5I2F7H2',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtstatus/resettimer' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::zjHw15AVvv3pCr7c',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtstatus/applyaction' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::b3O4AyGWDtLMsxdb',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtstatus/live_stats' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::7RxOncVT33eSJumo',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtstatus/resetlogin' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::kO9FbBCIYjcSVNre',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtstatus/resetwaktu' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::fwJyeJboiQDyH7m0',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtkartusoal' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::4vamDU98KHW8FQm6',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtkartusoal/create' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::wXIlvaZQBYLqQkME',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtkartusoal/delete' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbtkartusoal.delete',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtkartusoal/bulk-delete' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbtkartusoal.bulk_delete',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtkartusoal/generateBankFromKartu' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbtkartusoal.generate_bank_from_kartu',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtanalysis' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::RB2kEwJtowA4Wh8K',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtanalisis' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::Xh3MWAZta6kQ4r6d',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtcetak/kartupeserta' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::0YchOL9xiq37ug4W',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtcetak/kartumeja' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::alXIQTaQXKk6o8Dh',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtcetak/absenpeserta' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::IIzCeSLeNaNz9zoz',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtcetak/beritaacara' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::GYicYwOZzunHZLeQ',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtcetak/pesertaujian' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::5X5gOnhMdhsDUnQT',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtcetak/paktaintegritas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::57sEEpa3uIWCh0Q3',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtcetak/pengawas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::8NUqmznIvG0MFGC1',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/cekRemedial' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::paQw7geKRWourt6w',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/mulaiRemedial' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::qqxO5y9OZwBbBiQx',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/getSoalRemedial' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::TRciI71Cie2uoG37',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/saveJawabanRemedial' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::an6xRjJNx701rFaM',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/selesaiRemedial' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::exTysq9TC6R74AoL',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtsiswa/praktik' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::5P8HbH93EQL7q3zn',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtpraktik/templates' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::zAC5HbP9Y2EsFb5K',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtpraktik' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::Nb16co0sbnmDBjqV',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtjenis' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::K6Yc57CYGyDS7tuu',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtsesi' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::Y94w50EOjrxyQ1PS',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtruang' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::s95GoSTDr7gYlpFL',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtnomorpeserta' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::Mvab4oVw9jvr7fWY',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtsesisiswa' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::EiqUG1XsrYBpgPzU',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbtactivate' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::t0fuWC0rUbxQwZxc',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dataguru' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::bft8zV8wj4alycAT',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dataguru/list' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::0c8k8l6pde5YhBb0',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dataguru/data' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::6GIDFNJsE6C7hzpR',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dataguru/add' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::mW4hi1641AMc8NHy',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dataguru/create' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::L6YLloVX6u7prvmM',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dataguru/save' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::zdFFV5s4uq7s00MD',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dataguru/saveJabatan' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::npx7Qk3Mw1CwT35U',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dataguru/getAssignmentSource' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::4PHJSu90PgEcjM74',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dataguru/delete' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::0CcYinQWDBG5Tsyu',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dataguru/forcedelete' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::DibkBo9AYwohl2B8',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dataguru/hapus_semua' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::pcD8f9d1UtHRbDhQ',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dataguru/do_import' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::uFah98Bde7AGtdUP',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dataguru/downloadTemplate' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::N7HDMr5tkHU8UEJb',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dataguru/downloadData' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::DqLfcHQBv7qeeGYj',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dataguru/save_signature' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::Pl0Jb5dhUsxSuQ1S',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dataguru/delete_ttd' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::oznHnGf0FKLM9usH',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/datasiswa' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::Paqutbv6FIWkTS5u',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/datasiswa/list' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::8KaAbhy63WLVjBQN',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'generated::ke0tSijxPyliDRgJ',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/datasiswa/add' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::kt5AEodJJl3GUAid',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/datasiswa/create' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::ozsLUlWjQ3cNMM2w',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/datasiswa/updateData' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::XIjIfqVWQELzpBZy',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/datasiswa/delete' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::OZPWdhqHhEIYx6yX',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/datasiswa/do_import' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::uEOw1dSbY7RvuCBC',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/datasiswa/downloadTemplate' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::vnfdvhLzBhkdIohQ',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/datasiswa/editLogin' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::B58Qo302Pg5blhJZ',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/datakelas' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::fpw4OaCB0uao7knx',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/datajurusan' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::fkaB7ehKr0zkIopZ',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/datamapel' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::IxhOeJydwM8S67tq',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/datalogs' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::bFfr975tQRMlCB2h',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/datalogs/getlog' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::ZssC3P0lAJwP6y4P',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/settings' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::DDV6B4TzCApauMhF',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dbmanager' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::036FZLDqQgrZYy2X',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/dbclear' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::7iWu38MEczhq6Fwl',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/api/login' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.api.login',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/api/logout' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.api.logout',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/api/jadwal' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.api.jadwal',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/api/soal' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.api.soal',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/api/save-jawaban' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.api.save_jawaban',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/api/submit' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.api.submit',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/api/audit' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.api.audit',
          ),
          1 => NULL,
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/cbt/api/ping' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.api.ping',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      '/broadcasting/auth' => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::2QdywApg9T8FMq9k',
          ),
          1 => NULL,
          2 => 
          array (
            'GET' => 0,
            'POST' => 1,
            'HEAD' => 2,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
    ),
    2 => 
    array (
      0 => '{^(?|/horizon(?|/api/(?|m(?|onitoring/(?|([^/]++)(*:51)|(.*)(*:62))|etrics/(?|jobs/([^/]++)(*:93)|queues/([^/]++)(*:115)))|batches/(?|([^/]++)(*:144)|retry/([^/]++)(*:166))|jobs/(?|failed/([^/]++)(*:198)|retry/([^/]++)(*:220)|([^/]++)(*:236)))|(?:/((?:.*)))?(*:260))|/cbt(?|/(?|a(?|dmin/(?|jadwal/([0-9]+)/ubah(*:312)|nilai/([0-9]+)/koreksi/([0-9]+)(*:351)|cetak/peserta\\-ujian(?:/([^/]++))?(*:393)|master/(?|guru/([^/]++)(?|/(?|de(?|tail(*:440)|lete\\-foto(*:458))|edit(?|\\-mapel(*:481)|(*:489))|save\\-mapel(*:509)|force\\-delete(*:530)|upload\\-foto(*:550))|(*:559))|s(?|iswa/(?|download\\-data/([^/]++)(*:603)|([^/]++)(?|/(?|upload\\-foto(*:638)|edit(*:650))|(*:659)))|emester/([^/]++)/set\\-active(*:697))|jurusan/([^/]++)(?|(*:725)|/edit(*:738)|(*:746))|mapel/([^/]++)(?|(*:772)|/edit(*:785)|(*:793))|kelas/([^/]++)(?|(*:819)|/edit(*:832)|(*:840))|tahun/([^/]++)(?|(*:866)|/(?|edit(*:882)|set\\-active(*:901))|(*:910)))|exam/(?|jenis/([^/]++)(?|(*:945)|/edit(*:958)|(*:966))|ruang/([^/]++)(?|(*:992)|/edit(*:1005)|(*:1014))|sesi(?|/([^/]++)(?|(*:1043)|/edit(*:1057)|(*:1066))|\\-siswa/([^/]++)(*:1092))|pengawas\\-ruang/([^/]++)(?|(*:1129))|nomor\\-peserta/([^/]++)(*:1162))|backup/(?|download/([^/]++)(*:1199)|([^/]++)(*:1216)|restore(*:1232))|users/(?|admin/([^/]++)(?|(*:1268)|/(?|toggle\\-status(*:1295)|change\\-password(*:1320))|(*:1330))|guru/(?|activate/([^/]++)(*:1365)|([^/]++)/(?|toggle\\-status(*:1400)|reset\\-(?|login(*:1424)|password(*:1441))))|siswa/(?|activate/([^/]++)(*:1479)|([^/]++)/(?|toggle\\-status(*:1514)|reset\\-(?|login(*:1538)|password(*:1555))))|panitia/([^/]++)(?|(*:1586)|/(?|toggle\\-status(*:1613)|reset\\-login(*:1634)|change\\-password(*:1659))|(*:1669)))|logs/(?|hapuslog(?:/([^/]++))?(*:1710)|([^/]++)(*:1727)))|ttempts/([^/]++)/(?|questions/([^/]++)(*:1776)|f(?|inish(*:1794)|ullscreen\\-timeout\\-block(*:1828))|status(*:1844)))|p(?|engumuman/([0-9]+)(?|(*:1880))|r(?|aktik(?|\\-siswa/(?|([0-9]+)/konfirmasi(*:1932)|([0-9]+)/mengerjakan(*:1961)|([0-9]+)/hasil(*:1984)|([0-9]+)/waktu(*:2007)|([0-9]+)/submit(*:2031)|([0-9]+)/auto\\-submit(*:2061)|berkas/([0-9]+)(*:2085))|/(?|templates/(?|([0-9]+)(*:2120)|([0-9]+)/edit(*:2142)|([0-9]+)(?|(*:2162)))|([0-9]+)(?|(*:2184))|([0-9]+)/activate(*:2211)|([0-9]+)/monitor(*:2236)|([0-9]+)/monitor\\-data(*:2267)|([^/]++)/rubriks(?|(*:2295))|rubriks/([^/]++)(?|(*:2324)|/levels(*:2340))|levels/([^/]++)(?|(*:2368))|([^/]++)/hasil(*:2392)|([0-9]+)/hasil/export(*:2422)|([0-9]+)/hasil/cetak(*:2451)|hasil/([^/]++)(?|(*:2477)|/(?|nilai(*:2495)|assessor(*:2512)))|([0-9]+)/audit(*:2537)|([0-9]+)/audit/anomali(*:2568)|hasil/([0-9]+)/audit(*:2597)))|octor/(?|monitor/([^/]++)(*:2633)|attempts/([^/]++)/(?|re(?|set\\-(?|login(*:2681)|timer(*:2695))|take(*:2709))|add\\-time(*:2728)|unblock(*:2744)|force\\-finish(*:2766)))))|k(?|onfirmasi/([^/]++)(*:2801)|artu\\-soal/(?|([^/]++)(?|(*:2835)|/(?|d(?|etail(*:2857)|uplicate(*:2874)|ownload\\-(?|pdf(?|(*:2901)|\\-paket/([0-9]+)(*:2926))|word(*:2940)))|edit(*:2955)|items(?|(*:2972)|/(?|([^/]++)(?|(*:2996))|bulk\\-delete(*:3018)|reorder(*:3034)|auto\\-reorder(*:3056)|([^/]++)/clone(*:3079)))|su(?|bmit(*:3099)|ggest\\-improvement(*:3126))|approve(*:3143)|cancel\\-approval(*:3168)|return\\-for\\-revision(*:3198)|workflow\\-check(*:3222)|print\\-pdf(?|(*:3244)|\\-paket/([0-9]+)(*:3269))|generate\\-(?|bank(*:3296)|items\\-from\\-tp(*:3320))|validate\\-coverage(*:3348))|(*:3358))|bulk\\-delete(*:3380)|delete(*:3395)))|ujian/([^/]++)(*:3420)|hasil/([^/]++)(*:3443)|ttd/([0-9]+)(*:3464)|documents/(?|daftar\\-hadir/([^/]++)(*:3508)|berita\\-acara/([^/]++)(*:3539)|kartu\\-(?|meja/([^/]++)(*:3571)|pengawas/([^/]++)(*:3597))|p(?|akta\\-integritas/([^/]++)(*:3636)|eserta\\-ujian/([^/]++)(*:3667))|export/([^/]++)/download(*:3701)|import/([^/]++)(*:3725)|templates/(?|download/([^/]++)(*:3764)|import/([^/]++)(*:3788)))|l(?|aporan/(?|referensi/ruang\\-sesi/([^/]++)(*:3843)|berita\\-acara/([^/]++)(*:3874)|pakta\\-integritas/([^/]++)(*:3909)|([0-9]+)(*:3926)|([0-9]+)/cetak(*:3949)|([0-9]+)/setujui(*:3974)|([0-9]+)/tolak(*:3997)|([0-9]+)(*:4014))|earning\\-objectives/(?|([0-9]+)(?|(*:4058))|([0-9]+)/duplicate(*:4086)|([0-9]+)/toggle(*:4110)|([0-9]+)/approve(*:4135)))|qu(?|estion\\-banks/(?|([^/]++)(?|(*:4179)|/detail(?|(*:4198)|\\-json(*:4213)))|ge(?|t\\-detail(*:4238)|nerate\\-(?|ai(*:4260)|similar\\-ai(*:4280)))|api\\-(?|check\\-sync/([^/]++)(*:4319)|sync\\-kartu(*:4339))|reorder\\-questions(*:4367)|s(?|oal\\-tampil(*:4391)|ave\\-ai\\-generated(*:4418))|([^/]++)(?|/(?|e(?|dit(?|(*:4453)|or(*:4464))|xport\\-backup(*:4487))|buatsoal(*:4505)|soal\\-by\\-number(*:4530)|copy(*:4543))|(*:4553))|questions(?|(*:4575)|/([^/]++)(*:4593))|check\\-duplicate(*:4619)|([^/]++)/(?|validate\\-bloom(*:4655)|import(*:4670))|generate\\-from\\-kartu\\-item(*:4707)|paraphrase\\-question(*:4736)|improve\\-distractors(*:4765)|validate\\-question(*:4792)|([^/]++)/questions/import(*:4826))|ality/(?|r(?|ehash\\-bank/([^/]++)(*:4869)|asch\\-calibration/([^/]++)(*:4904))|i(?|tem\\-analysis/([^/]++)(*:4940)|rt\\-calibration/([^/]++)(*:4973))|dif\\-analysis/([^/]++)(*:5005)|ca(?|librate\\-bank/([^/]++)(*:5041)|paian\\-pembelajaran/(?|([^/]++)(*:5081)|seed(*:5094)))|export\\-item\\-analysis/([^/]++)(*:5136)))|schedules/(?|([^/]++)(*:5168)|bulk\\-delete(*:5189)|aktifkan\\-jadwal(*:5214)|([^/]++)(?|(*:5234)|/(?|toggle\\-status(*:5261)|generate\\-token(*:5285))))|grades/(?|([0-9]+)(*:5315)|a(?|ttempts/([0-9]+)/answers(*:5352)|nswers/(?|([0-9]+)/koreksi\\-esai(*:5393)|([0-9]+)/koreksi\\-jawaban(*:5427)))|([0-9]+)/recalculate(*:5458)|([0-9]+)/export\\-csv(*:5487)|answers/([^/]++)/ai\\-(?|grade(*:5525)|accept(*:5540)|history(*:5556))|([0-9]+)/batch\\-score(*:5587)|([0-9]+)/batch\\-violations(*:5622)|([0-9]+)/batch\\-mark(*:5651)|([0-9]+)/katrol(*:5675)))|banksoal/(?|editBank/([^/]++)(*:5715)|detail/([^/]++)(*:5739)|api\\-check\\-sync/([^/]++)(*:5773)|buatsoal/([^/]++)(*:5799)|import/([^/]++)(*:5823))|jadwal/add(?:/([^/]++))?(*:5857)|kartusoal/(?|edit/([^/]++)(*:5892)|detail/([^/]++)(*:5916)|printPdf(?|/([^/]++)(*:5945)|Paket/([^/]++)/([^/]++)(*:5977))|generate_bank/([^/]++)(*:6009))|\\-quality/item\\-analysis/([^/]++)(*:6052)|praktik/monitor/([^/]++)(*:6085))|/data(?|guru/(?|edit(?|/([^/]++)(*:6127)|mapel/([^/]++)(*:6150)|jabatan/([^/]++)(*:6175))|detail/([^/]++)(*:6200))|siswa/(?|edit/([^/]++)(*:6232)|downloadData/([^/]++)(*:6262)|uploadFile/([^/]++)(*:6290))|logs/hapuslog(?:/([^/]++))?(*:6327))|/storage/(.*)(?|(*:6353)))/?$}sDu',
    ),
    3 => 
    array (
      51 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.monitoring-tag.paginate',
          ),
          1 => 
          array (
            0 => 'tag',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      62 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.monitoring-tag.destroy',
          ),
          1 => 
          array (
            0 => 'tag',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      93 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.jobs-metrics.show',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      115 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.queues-metrics.show',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      144 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.jobs-batches.show',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      166 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.jobs-batches.retry',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      198 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.failed-jobs.show',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      220 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.retry-jobs.show',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      236 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.jobs.show',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      260 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'horizon.index',
            'view' => NULL,
          ),
          1 => 
          array (
            0 => 'view',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      312 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.jadwal.edit',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      351 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.nilai.koreksi',
          ),
          1 => 
          array (
            0 => 'id',
            1 => 'attempt',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      393 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.cetak.peserta_ujian',
            'mode' => NULL,
          ),
          1 => 
          array (
            0 => 'mode',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      440 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.detail',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      458 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.delete_foto',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      481 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.edit_mapel',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      489 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.edit',
          ),
          1 => 
          array (
            0 => 'guru',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      509 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.save_mapel',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      530 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.force_delete',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      550 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.upload_foto',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      559 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.show',
          ),
          1 => 
          array (
            0 => 'guru',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.update',
          ),
          1 => 
          array (
            0 => 'guru',
          ),
          2 => 
          array (
            'PUT' => 0,
            'PATCH' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        2 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.guru.destroy',
          ),
          1 => 
          array (
            0 => 'guru',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      603 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.siswa.download_data',
          ),
          1 => 
          array (
            0 => 'id_kelas',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      638 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.siswa.upload_foto',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      650 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.siswa.edit',
          ),
          1 => 
          array (
            0 => 'siswa',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      659 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.siswa.show',
          ),
          1 => 
          array (
            0 => 'siswa',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.siswa.update',
          ),
          1 => 
          array (
            0 => 'siswa',
          ),
          2 => 
          array (
            'PUT' => 0,
            'PATCH' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        2 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.siswa.destroy',
          ),
          1 => 
          array (
            0 => 'siswa',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      697 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.tahun.set_semester_active',
          ),
          1 => 
          array (
            0 => 'semester',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      725 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.jurusan.show',
          ),
          1 => 
          array (
            0 => 'jurusan',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      738 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.jurusan.edit',
          ),
          1 => 
          array (
            0 => 'jurusan',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      746 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.jurusan.update',
          ),
          1 => 
          array (
            0 => 'jurusan',
          ),
          2 => 
          array (
            'PUT' => 0,
            'PATCH' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.jurusan.destroy',
          ),
          1 => 
          array (
            0 => 'jurusan',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      772 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.mapel.show',
          ),
          1 => 
          array (
            0 => 'mapel',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      785 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.mapel.edit',
          ),
          1 => 
          array (
            0 => 'mapel',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      793 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.mapel.update',
          ),
          1 => 
          array (
            0 => 'mapel',
          ),
          2 => 
          array (
            'PUT' => 0,
            'PATCH' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.mapel.destroy',
          ),
          1 => 
          array (
            0 => 'mapel',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      819 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.kelas.show',
          ),
          1 => 
          array (
            0 => 'kela',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      832 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.kelas.edit',
          ),
          1 => 
          array (
            0 => 'kela',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      840 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.kelas.update',
          ),
          1 => 
          array (
            0 => 'kela',
          ),
          2 => 
          array (
            'PUT' => 0,
            'PATCH' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.kelas.destroy',
          ),
          1 => 
          array (
            0 => 'kela',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      866 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.tahun.show',
          ),
          1 => 
          array (
            0 => 'tahun',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      882 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.tahun.edit',
          ),
          1 => 
          array (
            0 => 'tahun',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      901 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.tahun.set_active',
          ),
          1 => 
          array (
            0 => 'tahun',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      910 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.tahun.update',
          ),
          1 => 
          array (
            0 => 'tahun',
          ),
          2 => 
          array (
            'PUT' => 0,
            'PATCH' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.master.tahun.destroy',
          ),
          1 => 
          array (
            0 => 'tahun',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      945 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.jenis.show',
          ),
          1 => 
          array (
            0 => 'jeni',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      958 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.jenis.edit',
          ),
          1 => 
          array (
            0 => 'jeni',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      966 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.jenis.update',
          ),
          1 => 
          array (
            0 => 'jeni',
          ),
          2 => 
          array (
            'PUT' => 0,
            'PATCH' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.jenis.destroy',
          ),
          1 => 
          array (
            0 => 'jeni',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      992 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.ruang.show',
          ),
          1 => 
          array (
            0 => 'ruang',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1005 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.ruang.edit',
          ),
          1 => 
          array (
            0 => 'ruang',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1014 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.ruang.update',
          ),
          1 => 
          array (
            0 => 'ruang',
          ),
          2 => 
          array (
            'PUT' => 0,
            'PATCH' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.ruang.destroy',
          ),
          1 => 
          array (
            0 => 'ruang',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1043 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.sesi.show',
          ),
          1 => 
          array (
            0 => 'sesi',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1057 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.sesi.edit',
          ),
          1 => 
          array (
            0 => 'sesi',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1066 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.sesi.update',
          ),
          1 => 
          array (
            0 => 'sesi',
          ),
          2 => 
          array (
            'PUT' => 0,
            'PATCH' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.sesi.destroy',
          ),
          1 => 
          array (
            0 => 'sesi',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1092 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.sesi_siswa.destroy',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1129 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.pengawas_ruang.update',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.pengawas_ruang.destroy',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1162 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.exam.nomor_peserta.update',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1199 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.backup.download',
          ),
          1 => 
          array (
            0 => 'filename',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1216 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.backup.destroy',
          ),
          1 => 
          array (
            0 => 'filename',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1232 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.backup.restore',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1268 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.admin.update',
          ),
          1 => 
          array (
            0 => 'user',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1295 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.admin.toggle_status',
          ),
          1 => 
          array (
            0 => 'user',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1320 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.admin.change_password',
          ),
          1 => 
          array (
            0 => 'user',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1330 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.admin.destroy',
          ),
          1 => 
          array (
            0 => 'user',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1365 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.guru.activate',
          ),
          1 => 
          array (
            0 => 'teacher',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1400 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.guru.toggle_status',
          ),
          1 => 
          array (
            0 => 'user',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1424 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.guru.reset_login',
          ),
          1 => 
          array (
            0 => 'user',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1441 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.guru.reset_password',
          ),
          1 => 
          array (
            0 => 'user',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1479 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.siswa.activate',
          ),
          1 => 
          array (
            0 => 'student',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1514 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.siswa.toggle_status',
          ),
          1 => 
          array (
            0 => 'user',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1538 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.siswa.reset_login',
          ),
          1 => 
          array (
            0 => 'user',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1555 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.siswa.reset_password',
          ),
          1 => 
          array (
            0 => 'user',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1586 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.panitia.update',
          ),
          1 => 
          array (
            0 => 'user',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1613 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.panitia.toggle_status',
          ),
          1 => 
          array (
            0 => 'user',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1634 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.panitia.reset_login',
          ),
          1 => 
          array (
            0 => 'user',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1659 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.panitia.change_password',
          ),
          1 => 
          array (
            0 => 'user',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1669 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.users.panitia.destroy',
          ),
          1 => 
          array (
            0 => 'user',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1710 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.logs.hapus_log',
            'id' => NULL,
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
            'DELETE' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1727 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.admin.logs.destroy',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1776 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question',
          ),
          1 => 
          array (
            0 => 'attemptId',
            1 => 'questionId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1794 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.finish',
          ),
          1 => 
          array (
            0 => 'attemptId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1828 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.fullscreen_timeout_block',
          ),
          1 => 
          array (
            0 => 'attemptId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1844 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.attempt_status',
          ),
          1 => 
          array (
            0 => 'attemptId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1880 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.pengumuman.show',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.pengumuman.update',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        2 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.pengumuman.destroy',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      1932 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik_siswa.konfirmasi',
          ),
          1 => 
          array (
            0 => 'praktikId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1961 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik_siswa.ujian',
          ),
          1 => 
          array (
            0 => 'praktikId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      1984 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik_siswa.hasil',
          ),
          1 => 
          array (
            0 => 'praktikId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2007 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik_siswa.waktu',
          ),
          1 => 
          array (
            0 => 'praktikId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2031 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik_siswa.submit',
          ),
          1 => 
          array (
            0 => 'praktikId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2061 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik_siswa.auto_submit',
          ),
          1 => 
          array (
            0 => 'praktikId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2085 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik_siswa.berkas.hapus',
          ),
          1 => 
          array (
            0 => 'fileId',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      2120 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.templates.show',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      2142 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.templates.edit',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2162 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.templates.update',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.templates.destroy',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      2184 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.show',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.update',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        2 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.destroy',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      2211 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.activate',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2236 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.monitor',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2267 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.monitor_data',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2295 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.rubriks.index',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.rubriks.store',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2324 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.rubriks.update',
          ),
          1 => 
          array (
            0 => 'rubrikId',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.rubriks.destroy',
          ),
          1 => 
          array (
            0 => 'rubrikId',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      2340 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.rubriks.levels.store',
          ),
          1 => 
          array (
            0 => 'rubrikId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2368 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.rubriks.levels.update',
          ),
          1 => 
          array (
            0 => 'levelId',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.rubriks.levels.destroy',
          ),
          1 => 
          array (
            0 => 'levelId',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      2392 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.hasil.index',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2422 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.hasil.export',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2451 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.hasil.cetak',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2477 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.hasil.show',
          ),
          1 => 
          array (
            0 => 'hasilId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      2495 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.hasil.nilai',
          ),
          1 => 
          array (
            0 => 'hasilId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2512 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.hasil.assessor',
          ),
          1 => 
          array (
            0 => 'hasilId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2537 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.audit.index',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2568 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.audit.anomali',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2597 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.praktik.audit.hasil',
          ),
          1 => 
          array (
            0 => 'hasilId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2633 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.proctor.monitor',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      2681 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.proctor.reset_login',
          ),
          1 => 
          array (
            0 => 'attemptId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2695 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.proctor.reset_timer',
          ),
          1 => 
          array (
            0 => 'attemptId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2709 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.proctor.retake',
          ),
          1 => 
          array (
            0 => 'attemptId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2728 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.proctor.add_time',
          ),
          1 => 
          array (
            0 => 'attemptId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2744 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.proctor.unblock',
          ),
          1 => 
          array (
            0 => 'attemptId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2766 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.proctor.force_finish',
          ),
          1 => 
          array (
            0 => 'attemptId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2801 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.view_konfirmasi',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      2835 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.show',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      2857 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.detail',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2874 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.duplicate',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2901 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.download_pdf',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2926 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.download_pdf_paket',
          ),
          1 => 
          array (
            0 => 'id',
            1 => 'bank',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      2940 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.download_word',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2955 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.edit',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2972 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.items.store',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      2996 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.items.update',
          ),
          1 => 
          array (
            0 => 'id',
            1 => 'itemId',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.items.destroy',
          ),
          1 => 
          array (
            0 => 'id',
            1 => 'itemId',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3018 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.items.bulk_delete',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3034 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.items.reorder',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3056 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.items.auto_reorder',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3079 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.items.clone',
          ),
          1 => 
          array (
            0 => 'id',
            1 => 'itemId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3099 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.submit',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3126 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.suggest_improvement',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3143 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.approve',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3168 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.cancel_approval',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3198 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.return_revision',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3222 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.workflow_check',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3244 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.print_pdf',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3269 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.print_pdf_paket',
          ),
          1 => 
          array (
            0 => 'id',
            1 => 'bank',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3296 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.generate_bank',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3320 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.generate_items_from_tp',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3348 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.validate_coverage',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3358 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.update',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.destroy',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3380 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.bulk_delete',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3395 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.kartu_soal.delete',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3420 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.view_ujian',
          ),
          1 => 
          array (
            0 => 'attemptId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3443 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.view_hasil',
          ),
          1 => 
          array (
            0 => 'attemptId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3464 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.ttd_siswa',
          ),
          1 => 
          array (
            0 => 'attemptId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3508 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.daftar_hadir',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3539 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.berita_acara',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3571 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.kartu_meja',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3597 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.kartu_pengawas',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3636 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.pakta_integritas',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3667 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.peserta_ujian',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3701 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.download',
          ),
          1 => 
          array (
            0 => 'export',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3725 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.import_detail',
          ),
          1 => 
          array (
            0 => 'import',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3764 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.templates.download',
          ),
          1 => 
          array (
            0 => 'template',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3788 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.documents.templates.import',
          ),
          1 => 
          array (
            0 => 'module',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3843 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.referensi.ruang_sesi',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3874 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.berita_acara.update',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3909 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.pakta.update',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3926 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.show',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      3949 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.cetak',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3974 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.approve',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      3997 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.reject',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4014 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.laporan.delete',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      4058 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.update',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.destroy',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      4086 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.duplicate',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4110 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.toggle',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4135 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.guru.tujuan.approve',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4179 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.show',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      4198 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.detail',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4213 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.detail_json',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4238 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.get_detail',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4260 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.generate_ai',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4280 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.generate_similar_ai',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4319 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.check_sync',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      4339 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.sync_kartu',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4367 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.reorder_questions',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4391 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.save_tampilkan',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4418 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.save_ai_generated',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4453 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.edit',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4464 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.editor',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4487 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.export_backup',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4505 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.buatsoal',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4530 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.soal_by_number',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4543 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.copy',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4553 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.update',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.destroy',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      4575 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.questions.store',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4593 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.questions.destroy',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      4619 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.check_duplicate',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4655 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.validate_bloom',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4670 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.questions.import',
          ),
          1 => 
          array (
            0 => 'bankId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4707 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.generate_from_kartu_item',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4736 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.paraphrase_question',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4765 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.improve_distractors',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4792 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.validate_question',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4826 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.question_banks.questions.import_store',
          ),
          1 => 
          array (
            0 => 'bankId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      4869 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.rehash_bank',
          ),
          1 => 
          array (
            0 => 'bankId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      4904 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.rasch_calibration',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      4940 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.item_analysis',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      4973 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.irt_calibration',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5005 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.dif_analysis',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5041 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.calibrate_bank',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5081 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.capaian.destroy',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5094 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.capaian.seed',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5136 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.quality.export_item_analysis',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5168 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.schedules.show',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5189 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.schedules.bulk_delete',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5214 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.schedules.aktifkan_jadwal',
          ),
          1 => 
          array (
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5234 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.schedules.update',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.schedules.destroy',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'DELETE' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5261 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.schedules.toggle_status',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5285 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.schedules.generate_token',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5315 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.grades.index',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5352 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.grades.student_answers',
          ),
          1 => 
          array (
            0 => 'attemptId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5393 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.grades.koreksi_esai',
          ),
          1 => 
          array (
            0 => 'answerId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5427 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.grades.koreksi_jawaban',
          ),
          1 => 
          array (
            0 => 'answerId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5458 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.grades.recalculate',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5487 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.grades.export_csv',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5525 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.grades.ai_grade',
          ),
          1 => 
          array (
            0 => 'answerId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5540 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.grades.ai_accept',
          ),
          1 => 
          array (
            0 => 'answerId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5556 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.grades.ai_history',
          ),
          1 => 
          array (
            0 => 'answerId',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5587 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.grades.batch_score',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5622 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.grades.batch_violations',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5651 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.grades.batch_mark',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5675 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'cbt.grades.katrol',
          ),
          1 => 
          array (
            0 => 'scheduleId',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => false,
          6 => NULL,
        ),
      ),
      5715 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::IGh41JaZalU9DeAT',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5739 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::2rfGYQTrqM4qwiNw',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5773 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::MQ7B0xPEI45u4pYK',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5799 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::zjbRQl2SVBN7aUXd',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5823 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::mmbPn2vIJys3dysF',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5857 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::AtaC03r3nAbSUIkV',
            'id' => NULL,
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5892 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::DfrTW7GdHuVH19xs',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5916 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::qiZ2mTo7DNCW1O64',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5945 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::xzfRwaC9gAddBlfG',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      5977 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::jNttsVRyjPe7UcHF',
          ),
          1 => 
          array (
            0 => 'id',
            1 => 'bank',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      6009 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::JDFxJvgr0iNhs8cH',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      6052 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::BqI4OpMN8JAELPiG',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      6085 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::tJIuIcOhehXO8qxT',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      6127 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::S4HtN7pTaPC8hBx5',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      6150 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::ogJtcAGFlyajQbHW',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      6175 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::v0K9qUC7XPm15Dhw',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      6200 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::byYJx08AoiIIFTA1',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      6232 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::4hM7acZd6mIBfmaV',
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      6262 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::V53wD4TRLUQXIAfh',
          ),
          1 => 
          array (
            0 => 'id_kelas',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      6290 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::9I0m6WQD6GvrYiZH',
          ),
          1 => 
          array (
            0 => 'id_siswa',
          ),
          2 => 
          array (
            'POST' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      6327 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'generated::fJ7MSq76RyD2w8dE',
            'id' => NULL,
          ),
          1 => 
          array (
            0 => 'id',
          ),
          2 => 
          array (
            'POST' => 0,
            'DELETE' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
      ),
      6353 => 
      array (
        0 => 
        array (
          0 => 
          array (
            '_route' => 'storage.local',
          ),
          1 => 
          array (
            0 => 'path',
          ),
          2 => 
          array (
            'GET' => 0,
            'HEAD' => 1,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        1 => 
        array (
          0 => 
          array (
            '_route' => 'storage.local.upload',
          ),
          1 => 
          array (
            0 => 'path',
          ),
          2 => 
          array (
            'PUT' => 0,
          ),
          3 => NULL,
          4 => false,
          5 => true,
          6 => NULL,
        ),
        2 => 
        array (
          0 => NULL,
          1 => NULL,
          2 => NULL,
          3 => NULL,
          4 => false,
          5 => false,
          6 => 0,
        ),
      ),
    ),
    4 => NULL,
  ),
  'attributes' => 
  array (
    'horizon.stats.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/stats',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\DashboardStatsController@index',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\DashboardStatsController@index',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.stats.index',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.workload.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/workload',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\WorkloadController@index',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\WorkloadController@index',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.workload.index',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.masters.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/masters',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\MasterSupervisorController@index',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\MasterSupervisorController@index',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.masters.index',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.monitoring.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/monitoring',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\MonitoringController@index',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\MonitoringController@index',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.monitoring.index',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.monitoring.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'horizon/api/monitoring',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\MonitoringController@store',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\MonitoringController@store',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.monitoring.store',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.monitoring-tag.paginate' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/monitoring/{tag}',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\MonitoringController@paginate',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\MonitoringController@paginate',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.monitoring-tag.paginate',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.monitoring-tag.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'horizon/api/monitoring/{tag}',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\MonitoringController@destroy',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\MonitoringController@destroy',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.monitoring-tag.destroy',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'tag' => '.*',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.jobs-metrics.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/metrics/jobs',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\JobMetricsController@index',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\JobMetricsController@index',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.jobs-metrics.index',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.jobs-metrics.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/metrics/jobs/{id}',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\JobMetricsController@show',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\JobMetricsController@show',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.jobs-metrics.show',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.queues-metrics.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/metrics/queues',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\QueueMetricsController@index',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\QueueMetricsController@index',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.queues-metrics.index',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.queues-metrics.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/metrics/queues/{id}',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\QueueMetricsController@show',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\QueueMetricsController@show',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.queues-metrics.show',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.jobs-batches.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/batches',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\BatchesController@index',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\BatchesController@index',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.jobs-batches.index',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.jobs-batches.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/batches/{id}',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\BatchesController@show',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\BatchesController@show',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.jobs-batches.show',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.jobs-batches.retry' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'horizon/api/batches/retry/{id}',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\BatchesController@retry',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\BatchesController@retry',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.jobs-batches.retry',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.pending-jobs.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/jobs/pending',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\PendingJobsController@index',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\PendingJobsController@index',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.pending-jobs.index',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.completed-jobs.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/jobs/completed',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\CompletedJobsController@index',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\CompletedJobsController@index',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.completed-jobs.index',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.silenced-jobs.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/jobs/silenced',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\SilencedJobsController@index',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\SilencedJobsController@index',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.silenced-jobs.index',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.failed-jobs.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/jobs/failed',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\FailedJobsController@index',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\FailedJobsController@index',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.failed-jobs.index',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.failed-jobs.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/jobs/failed/{id}',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\FailedJobsController@show',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\FailedJobsController@show',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.failed-jobs.show',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.retry-jobs.show' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'horizon/api/jobs/retry/{id}',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\RetryController@store',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\RetryController@store',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.retry-jobs.show',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.jobs.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/api/jobs/{id}',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\JobsController@show',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\JobsController@show',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon/api',
        'where' => 
        array (
        ),
        'as' => 'horizon.jobs.show',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'horizon.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'horizon/{view?}',
      'action' => 
      array (
        'domain' => NULL,
        'middleware' => 'horizon',
        'uses' => 'Laravel\\Horizon\\Http\\Controllers\\HomeController@index',
        'controller' => 'Laravel\\Horizon\\Http\\Controllers\\HomeController@index',
        'namespace' => 'Laravel\\Horizon\\Http\\Controllers',
        'prefix' => 'horizon',
        'where' => 
        array (
        ),
        'as' => 'horizon.index',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'view' => '(.*)',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::GRRLAZi795B0ppkA' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'up',
      'action' => 
      array (
        'uses' => 'Illuminate\\Foundation\\Http\\HealthCheck@__invoke',
        'controller' => 'Illuminate\\Foundation\\Http\\HealthCheck',
        'as' => 'generated::GRRLAZi795B0ppkA',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::ZNWdGIzp1OG5cMdx' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => '/',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:432:"function (\\Illuminate\\Http\\Request $request) {
    if (\\Illuminate\\Support\\Facades\\Auth::check()) {
        $user = \\Illuminate\\Support\\Facades\\Auth::user();
        if ($user->hasRole([\'admin\', \'guru\', \'panitia\', \'pengawas\'])) {
            return \\redirect()->route(\'cbt.admin.dashboard\');
        }

        return \\redirect()->to(\'/cbt/siswa\');
    }

    return \\redirect()->to(\\App\\Support\\AuthRedirect::guestUrl($request));
}";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"0000000000000f0f0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::ZNWdGIzp1OG5cMdx',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'login' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'login',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\AuthController@showStudentLogin',
        'controller' => 'App\\Http\\Controllers\\AuthController@showStudentLogin',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'login',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'login.student' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'login/siswa',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\AuthController@showStudentLogin',
        'controller' => 'App\\Http\\Controllers\\AuthController@showStudentLogin',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'login.student',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'login.admin' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'auth',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\AuthController@showAdminLogin',
        'controller' => 'App\\Http\\Controllers\\AuthController@showAdminLogin',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'login.admin',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::suIATg8bM2Vi4bIM' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'admin/auth',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:42:"fn () => \\redirect()->route(\'login.admin\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"0000000000000f140000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::suIATg8bM2Vi4bIM',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::1x3LIQazbGn3fzT7' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'admin/login',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:42:"fn () => \\redirect()->route(\'login.admin\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"0000000000000f160000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::1x3LIQazbGn3fzT7',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::IGzukyyuRnuaoWrF' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'login',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\AuthController@login',
        'controller' => 'App\\Http\\Controllers\\AuthController@login',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::IGzukyyuRnuaoWrF',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'login.staff' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'auth',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\AuthController@loginStaff',
        'controller' => 'App\\Http\\Controllers\\AuthController@loginStaff',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'login.staff',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'logout' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'logout',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\AuthController@logout',
        'controller' => 'App\\Http\\Controllers\\AuthController@logout',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'logout',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'api.v1.auth.login' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'api/v1/auth/login',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\Api\\AuthApiController@login',
        'controller' => 'App\\Http\\Controllers\\Api\\AuthApiController@login',
        'as' => 'api.v1.auth.login',
        'namespace' => NULL,
        'prefix' => '/api/v1/auth',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'api.v1.auth.logout' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'api/v1/auth/logout',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\Api\\AuthApiController@logout',
        'controller' => 'App\\Http\\Controllers\\Api\\AuthApiController@logout',
        'as' => 'api.v1.auth.logout',
        'namespace' => NULL,
        'prefix' => '/api/v1/auth',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'api.v1.auth.me' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'api/v1/auth/me',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\Api\\AuthApiController@me',
        'controller' => 'App\\Http\\Controllers\\Api\\AuthApiController@me',
        'as' => 'api.v1.auth.me',
        'namespace' => NULL,
        'prefix' => '/api/v1/auth',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:50:"fn () => \\redirect()->route(\'cbt.admin.dashboard\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"0000000000000f220000000000000000";}}',
        'as' => 'cbt.admin.',
        'namespace' => NULL,
        'prefix' => 'cbt/admin',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.generated::KohiL2SFndQlDIFi' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/dashboard',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:50:"fn () => \\redirect()->route(\'cbt.admin.dashboard\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"0000000000000f240000000000000000";}}',
        'as' => 'cbt.admin.generated::KohiL2SFndQlDIFi',
        'namespace' => NULL,
        'prefix' => 'cbt/admin',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.bank_soal' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/bank-soal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\AdminCbtController@bankSoal',
        'controller' => 'App\\Http\\Controllers\\AdminCbtController@bankSoal',
        'as' => 'cbt.admin.bank_soal',
        'namespace' => NULL,
        'prefix' => 'cbt/admin',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.jadwal' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/jadwal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\AdminCbtController@jadwal',
        'controller' => 'App\\Http\\Controllers\\AdminCbtController@jadwal',
        'as' => 'cbt.admin.jadwal',
        'namespace' => NULL,
        'prefix' => 'cbt/admin',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.jadwal.create' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/jadwal/tambah',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\AdminCbtController@jadwalCreate',
        'controller' => 'App\\Http\\Controllers\\AdminCbtController@jadwalCreate',
        'as' => 'cbt.admin.jadwal.create',
        'namespace' => NULL,
        'prefix' => 'cbt/admin',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.jadwal.edit' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/jadwal/{id}/ubah',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\AdminCbtController@jadwalEdit',
        'controller' => 'App\\Http\\Controllers\\AdminCbtController@jadwalEdit',
        'as' => 'cbt.admin.jadwal.edit',
        'namespace' => NULL,
        'prefix' => 'cbt/admin',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.pengawas' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/pengawas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\AdminCbtController@pengawas',
        'controller' => 'App\\Http\\Controllers\\AdminCbtController@pengawas',
        'as' => 'cbt.admin.pengawas',
        'namespace' => NULL,
        'prefix' => 'cbt/admin',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.nilai' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/nilai',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\AdminCbtController@nilai',
        'controller' => 'App\\Http\\Controllers\\AdminCbtController@nilai',
        'as' => 'cbt.admin.nilai',
        'namespace' => NULL,
        'prefix' => 'cbt/admin',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.nilai.koreksi' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/nilai/{id}/koreksi/{attempt}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\AdminCbtController@nilaiKoreksi',
        'controller' => 'App\\Http\\Controllers\\AdminCbtController@nilaiKoreksi',
        'as' => 'cbt.admin.nilai.koreksi',
        'namespace' => NULL,
        'prefix' => 'cbt/admin',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
        'attempt' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cetak' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/cetak',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\AdminCbtController@cetak',
        'controller' => 'App\\Http\\Controllers\\AdminCbtController@cetak',
        'as' => 'cbt.admin.cetak',
        'namespace' => NULL,
        'prefix' => 'cbt/admin',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cetak.kartu_peserta' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/cetak/kartu-peserta',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtCetakController@kartuPeserta',
        'controller' => 'App\\Http\\Controllers\\CbtCetakController@kartuPeserta',
        'as' => 'cbt.admin.cetak.kartu_peserta',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/cetak',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cetak.kartu_meja' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/cetak/kartu-meja',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtCetakController@kartuMeja',
        'controller' => 'App\\Http\\Controllers\\CbtCetakController@kartuMeja',
        'as' => 'cbt.admin.cetak.kartu_meja',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/cetak',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cetak.absen_peserta' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/cetak/absen-peserta',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtCetakController@absenPeserta',
        'controller' => 'App\\Http\\Controllers\\CbtCetakController@absenPeserta',
        'as' => 'cbt.admin.cetak.absen_peserta',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/cetak',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cetak.berita_acara' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/cetak/berita-acara',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtCetakController@beritaAcara',
        'controller' => 'App\\Http\\Controllers\\CbtCetakController@beritaAcara',
        'as' => 'cbt.admin.cetak.berita_acara',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/cetak',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cetak.pakta_integritas' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/cetak/pakta-integritas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtCetakController@paktaIntegritas',
        'controller' => 'App\\Http\\Controllers\\CbtCetakController@paktaIntegritas',
        'as' => 'cbt.admin.cetak.pakta_integritas',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/cetak',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cetak.peserta_ujian' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/cetak/peserta-ujian/{mode?}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtCetakController@pesertaUjian',
        'controller' => 'App\\Http\\Controllers\\CbtCetakController@pesertaUjian',
        'as' => 'cbt.admin.cetak.peserta_ujian',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/cetak',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cetak.kartu_pengawas' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/cetak/kartu-pengawas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtCetakController@kartuPengawas',
        'controller' => 'App\\Http\\Controllers\\CbtCetakController@kartuPengawas',
        'as' => 'cbt.admin.cetak.kartu_pengawas',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/cetak',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cetak.pengawas' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/cetak/pengawas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtCetakController@pengawas',
        'controller' => 'App\\Http\\Controllers\\CbtCetakController@pengawas',
        'as' => 'cbt.admin.cetak.pengawas',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/cetak',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cetak.siswa_data' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/cetak/siswa-data',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtCetakController@getSiswaData',
        'controller' => 'App\\Http\\Controllers\\CbtCetakController@getSiswaData',
        'as' => 'cbt.admin.cetak.siswa_data',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/cetak',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cetak.absen_data' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/cetak/absen-data',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtCetakController@getAbsenData',
        'controller' => 'App\\Http\\Controllers\\CbtCetakController@getAbsenData',
        'as' => 'cbt.admin.cetak.absen_data',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/cetak',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cetak.berita_data' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/cetak/berita-data',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtCetakController@getBeritaData',
        'controller' => 'App\\Http\\Controllers\\CbtCetakController@getBeritaData',
        'as' => 'cbt.admin.cetak.berita_data',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/cetak',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cetak.pengawas_data' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/cetak/pengawas-data',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtCetakController@getPengawasData',
        'controller' => 'App\\Http\\Controllers\\CbtCetakController@getPengawasData',
        'as' => 'cbt.admin.cetak.pengawas_data',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/cetak',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cetak.jadwal_pengawas' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/cetak/jadwal-pengawas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtCetakController@getJadwalPengawas',
        'controller' => 'App\\Http\\Controllers\\CbtCetakController@getJadwalPengawas',
        'as' => 'cbt.admin.cetak.jadwal_pengawas',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/cetak',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cetak.save_kop' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/cetak/save-kop',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtCetakController@saveKop',
        'controller' => 'App\\Http\\Controllers\\CbtCetakController@saveKop',
        'as' => 'cbt.admin.cetak.save_kop',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/cetak',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.list' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/guru/list',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@list',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@list',
        'as' => 'cbt.admin.master.guru.list',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.data' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/guru/data',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@data',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@data',
        'as' => 'cbt.admin.master.guru.data',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.template' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/guru/template',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@downloadTemplate',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@downloadTemplate',
        'as' => 'cbt.admin.master.guru.template',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.download_data' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/guru/download-data',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@downloadData',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@downloadData',
        'as' => 'cbt.admin.master.guru.download_data',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.import' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/guru/import',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@import',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@import',
        'as' => 'cbt.admin.master.guru.import',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.bulk_destroy' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/guru/bulk-destroy',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@bulkDestroy',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@bulkDestroy',
        'as' => 'cbt.admin.master.guru.bulk_destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.detail' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/guru/{id}/detail',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@detail',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@detail',
        'as' => 'cbt.admin.master.guru.detail',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.edit_mapel' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/guru/{id}/edit-mapel',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@editMapel',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@editMapel',
        'as' => 'cbt.admin.master.guru.edit_mapel',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.save_mapel' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/guru/{id}/save-mapel',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@saveMapel',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@saveMapel',
        'as' => 'cbt.admin.master.guru.save_mapel',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.save_mapel_alt' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/guru/save-mapel',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@saveMapel',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@saveMapel',
        'as' => 'cbt.admin.master.guru.save_mapel_alt',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.force_delete' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/guru/{id}/force-delete',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@forceDelete',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@forceDelete',
        'as' => 'cbt.admin.master.guru.force_delete',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.upload_foto' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/guru/{id}/upload-foto',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@uploadFoto',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@uploadFoto',
        'as' => 'cbt.admin.master.guru.upload_foto',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.delete_foto' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/guru/{id}/delete-foto',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@deleteFoto',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@deleteFoto',
        'as' => 'cbt.admin.master.guru.delete_foto',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.save_signature' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/guru/save-signature',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@saveSignature',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@saveSignature',
        'as' => 'cbt.admin.master.guru.save_signature',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.delete_signature' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/guru/delete-signature',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@deleteSignature',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@deleteSignature',
        'as' => 'cbt.admin.master.guru.delete_signature',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.assignment_source' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/guru/assignment-source',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@getAssignmentSource',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@getAssignmentSource',
        'as' => 'cbt.admin.master.guru.assignment_source',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/guru',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.guru.index',
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@index',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.create' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/guru/create',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.guru.create',
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@create',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@create',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/guru',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.guru.store',
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@store',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@store',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/guru/{guru}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.guru.show',
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@show',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@show',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.edit' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/guru/{guru}/edit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.guru.edit',
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@edit',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@edit',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
        1 => 'PATCH',
      ),
      'uri' => 'cbt/admin/master/guru/{guru}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.guru.update',
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@update',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@update',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.guru.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/admin/master/guru/{guru}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.guru.destroy',
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@destroy',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.siswa.list' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/siswa/list',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@list',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@list',
        'as' => 'cbt.admin.master.siswa.list',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.siswa.template' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/siswa/template',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@downloadTemplate',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@downloadTemplate',
        'as' => 'cbt.admin.master.siswa.template',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.siswa.download_data' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/siswa/download-data/{id_kelas}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@downloadData',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@downloadData',
        'as' => 'cbt.admin.master.siswa.download_data',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.siswa.import' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/siswa/import',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@import',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@import',
        'as' => 'cbt.admin.master.siswa.import',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.siswa.bulk_action' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/siswa/bulk-action',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@delete',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@delete',
        'as' => 'cbt.admin.master.siswa.bulk_action',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.siswa.upload_foto' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/siswa/{id}/upload-foto',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@uploadFile',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@uploadFile',
        'as' => 'cbt.admin.master.siswa.upload_foto',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.siswa.edit_login' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/siswa/edit-login',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@editLogin',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@editLogin',
        'as' => 'cbt.admin.master.siswa.edit_login',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.siswa.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/siswa',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.siswa.index',
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@index',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.siswa.create' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/siswa/create',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.siswa.create',
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@create',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@create',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.siswa.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/siswa',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.siswa.store',
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@store',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@store',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.siswa.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/siswa/{siswa}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.siswa.show',
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@show',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@show',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.siswa.edit' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/siswa/{siswa}/edit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.siswa.edit',
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@edit',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@edit',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.siswa.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
        1 => 'PATCH',
      ),
      'uri' => 'cbt/admin/master/siswa/{siswa}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.siswa.update',
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@update',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@update',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.siswa.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/admin/master/siswa/{siswa}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.siswa.destroy',
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@destroy',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.jurusan.template' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/jurusan/template',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\MajorController@downloadTemplate',
        'controller' => 'App\\Http\\Controllers\\Master\\MajorController@downloadTemplate',
        'as' => 'cbt.admin.master.jurusan.template',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.jurusan.import' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/jurusan/import',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\MajorController@import',
        'controller' => 'App\\Http\\Controllers\\Master\\MajorController@import',
        'as' => 'cbt.admin.master.jurusan.import',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.jurusan.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/jurusan',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.jurusan.index',
        'uses' => 'App\\Http\\Controllers\\Master\\MajorController@index',
        'controller' => 'App\\Http\\Controllers\\Master\\MajorController@index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.jurusan.create' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/jurusan/create',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.jurusan.create',
        'uses' => 'App\\Http\\Controllers\\Master\\MajorController@create',
        'controller' => 'App\\Http\\Controllers\\Master\\MajorController@create',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.jurusan.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/jurusan',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.jurusan.store',
        'uses' => 'App\\Http\\Controllers\\Master\\MajorController@store',
        'controller' => 'App\\Http\\Controllers\\Master\\MajorController@store',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.jurusan.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/jurusan/{jurusan}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.jurusan.show',
        'uses' => 'App\\Http\\Controllers\\Master\\MajorController@show',
        'controller' => 'App\\Http\\Controllers\\Master\\MajorController@show',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.jurusan.edit' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/jurusan/{jurusan}/edit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.jurusan.edit',
        'uses' => 'App\\Http\\Controllers\\Master\\MajorController@edit',
        'controller' => 'App\\Http\\Controllers\\Master\\MajorController@edit',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.jurusan.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
        1 => 'PATCH',
      ),
      'uri' => 'cbt/admin/master/jurusan/{jurusan}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.jurusan.update',
        'uses' => 'App\\Http\\Controllers\\Master\\MajorController@update',
        'controller' => 'App\\Http\\Controllers\\Master\\MajorController@update',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.jurusan.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/admin/master/jurusan/{jurusan}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.jurusan.destroy',
        'uses' => 'App\\Http\\Controllers\\Master\\MajorController@destroy',
        'controller' => 'App\\Http\\Controllers\\Master\\MajorController@destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.mapel.template' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/mapel/template',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\SubjectController@downloadTemplate',
        'controller' => 'App\\Http\\Controllers\\Master\\SubjectController@downloadTemplate',
        'as' => 'cbt.admin.master.mapel.template',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.mapel.import' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/mapel/import',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\SubjectController@import',
        'controller' => 'App\\Http\\Controllers\\Master\\SubjectController@import',
        'as' => 'cbt.admin.master.mapel.import',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.mapel.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/mapel',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.mapel.index',
        'uses' => 'App\\Http\\Controllers\\Master\\SubjectController@index',
        'controller' => 'App\\Http\\Controllers\\Master\\SubjectController@index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.mapel.create' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/mapel/create',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.mapel.create',
        'uses' => 'App\\Http\\Controllers\\Master\\SubjectController@create',
        'controller' => 'App\\Http\\Controllers\\Master\\SubjectController@create',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.mapel.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/mapel',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.mapel.store',
        'uses' => 'App\\Http\\Controllers\\Master\\SubjectController@store',
        'controller' => 'App\\Http\\Controllers\\Master\\SubjectController@store',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.mapel.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/mapel/{mapel}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.mapel.show',
        'uses' => 'App\\Http\\Controllers\\Master\\SubjectController@show',
        'controller' => 'App\\Http\\Controllers\\Master\\SubjectController@show',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.mapel.edit' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/mapel/{mapel}/edit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.mapel.edit',
        'uses' => 'App\\Http\\Controllers\\Master\\SubjectController@edit',
        'controller' => 'App\\Http\\Controllers\\Master\\SubjectController@edit',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.mapel.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
        1 => 'PATCH',
      ),
      'uri' => 'cbt/admin/master/mapel/{mapel}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.mapel.update',
        'uses' => 'App\\Http\\Controllers\\Master\\SubjectController@update',
        'controller' => 'App\\Http\\Controllers\\Master\\SubjectController@update',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.mapel.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/admin/master/mapel/{mapel}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.mapel.destroy',
        'uses' => 'App\\Http\\Controllers\\Master\\SubjectController@destroy',
        'controller' => 'App\\Http\\Controllers\\Master\\SubjectController@destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.kelas.bulk_destroy' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/kelas/bulk-destroy',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\ClassroomController@bulkDestroy',
        'controller' => 'App\\Http\\Controllers\\Master\\ClassroomController@bulkDestroy',
        'as' => 'cbt.admin.master.kelas.bulk_destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.kelas.template' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/kelas/template',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\ClassroomController@downloadTemplate',
        'controller' => 'App\\Http\\Controllers\\Master\\ClassroomController@downloadTemplate',
        'as' => 'cbt.admin.master.kelas.template',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.kelas.import' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/kelas/import',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\ClassroomController@import',
        'controller' => 'App\\Http\\Controllers\\Master\\ClassroomController@import',
        'as' => 'cbt.admin.master.kelas.import',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.kelas.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/kelas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.kelas.index',
        'uses' => 'App\\Http\\Controllers\\Master\\ClassroomController@index',
        'controller' => 'App\\Http\\Controllers\\Master\\ClassroomController@index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.kelas.create' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/kelas/create',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.kelas.create',
        'uses' => 'App\\Http\\Controllers\\Master\\ClassroomController@create',
        'controller' => 'App\\Http\\Controllers\\Master\\ClassroomController@create',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.kelas.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/kelas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.kelas.store',
        'uses' => 'App\\Http\\Controllers\\Master\\ClassroomController@store',
        'controller' => 'App\\Http\\Controllers\\Master\\ClassroomController@store',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.kelas.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/kelas/{kela}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.kelas.show',
        'uses' => 'App\\Http\\Controllers\\Master\\ClassroomController@show',
        'controller' => 'App\\Http\\Controllers\\Master\\ClassroomController@show',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.kelas.edit' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/kelas/{kela}/edit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.kelas.edit',
        'uses' => 'App\\Http\\Controllers\\Master\\ClassroomController@edit',
        'controller' => 'App\\Http\\Controllers\\Master\\ClassroomController@edit',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.kelas.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
        1 => 'PATCH',
      ),
      'uri' => 'cbt/admin/master/kelas/{kela}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.kelas.update',
        'uses' => 'App\\Http\\Controllers\\Master\\ClassroomController@update',
        'controller' => 'App\\Http\\Controllers\\Master\\ClassroomController@update',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.kelas.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/admin/master/kelas/{kela}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.kelas.destroy',
        'uses' => 'App\\Http\\Controllers\\Master\\ClassroomController@destroy',
        'controller' => 'App\\Http\\Controllers\\Master\\ClassroomController@destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.tahun.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/tahun',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.tahun.index',
        'uses' => 'App\\Http\\Controllers\\Master\\AcademicYearController@index',
        'controller' => 'App\\Http\\Controllers\\Master\\AcademicYearController@index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.tahun.create' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/tahun/create',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.tahun.create',
        'uses' => 'App\\Http\\Controllers\\Master\\AcademicYearController@create',
        'controller' => 'App\\Http\\Controllers\\Master\\AcademicYearController@create',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.tahun.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/tahun',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.tahun.store',
        'uses' => 'App\\Http\\Controllers\\Master\\AcademicYearController@store',
        'controller' => 'App\\Http\\Controllers\\Master\\AcademicYearController@store',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.tahun.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/tahun/{tahun}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.tahun.show',
        'uses' => 'App\\Http\\Controllers\\Master\\AcademicYearController@show',
        'controller' => 'App\\Http\\Controllers\\Master\\AcademicYearController@show',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.tahun.edit' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/master/tahun/{tahun}/edit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.tahun.edit',
        'uses' => 'App\\Http\\Controllers\\Master\\AcademicYearController@edit',
        'controller' => 'App\\Http\\Controllers\\Master\\AcademicYearController@edit',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.tahun.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
        1 => 'PATCH',
      ),
      'uri' => 'cbt/admin/master/tahun/{tahun}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.tahun.update',
        'uses' => 'App\\Http\\Controllers\\Master\\AcademicYearController@update',
        'controller' => 'App\\Http\\Controllers\\Master\\AcademicYearController@update',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.tahun.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/admin/master/tahun/{tahun}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.master.tahun.destroy',
        'uses' => 'App\\Http\\Controllers\\Master\\AcademicYearController@destroy',
        'controller' => 'App\\Http\\Controllers\\Master\\AcademicYearController@destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.tahun.set_active' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/tahun/{tahun}/set-active',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\AcademicYearController@setActive',
        'controller' => 'App\\Http\\Controllers\\Master\\AcademicYearController@setActive',
        'as' => 'cbt.admin.master.tahun.set_active',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.master.tahun.set_semester_active' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/master/semester/{semester}/set-active',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\AcademicYearController@setSemesterActive',
        'controller' => 'App\\Http\\Controllers\\Master\\AcademicYearController@setSemesterActive',
        'as' => 'cbt.admin.master.tahun.set_semester_active',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/master',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.jenis.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/exam/jenis',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.jenis.index',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamTypeController@index',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamTypeController@index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.jenis.create' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/exam/jenis/create',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.jenis.create',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamTypeController@create',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamTypeController@create',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.jenis.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/exam/jenis',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.jenis.store',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamTypeController@store',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamTypeController@store',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.jenis.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/exam/jenis/{jeni}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.jenis.show',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamTypeController@show',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamTypeController@show',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.jenis.edit' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/exam/jenis/{jeni}/edit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.jenis.edit',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamTypeController@edit',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamTypeController@edit',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.jenis.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
        1 => 'PATCH',
      ),
      'uri' => 'cbt/admin/exam/jenis/{jeni}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.jenis.update',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamTypeController@update',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamTypeController@update',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.jenis.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/admin/exam/jenis/{jeni}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.jenis.destroy',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamTypeController@destroy',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamTypeController@destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.ruang.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/exam/ruang',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.ruang.index',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamRoomController@index',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamRoomController@index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.ruang.create' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/exam/ruang/create',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.ruang.create',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamRoomController@create',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamRoomController@create',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.ruang.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/exam/ruang',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.ruang.store',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamRoomController@store',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamRoomController@store',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.ruang.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/exam/ruang/{ruang}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.ruang.show',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamRoomController@show',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamRoomController@show',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.ruang.edit' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/exam/ruang/{ruang}/edit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.ruang.edit',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamRoomController@edit',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamRoomController@edit',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.ruang.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
        1 => 'PATCH',
      ),
      'uri' => 'cbt/admin/exam/ruang/{ruang}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.ruang.update',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamRoomController@update',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamRoomController@update',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.ruang.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/admin/exam/ruang/{ruang}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.ruang.destroy',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamRoomController@destroy',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamRoomController@destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.sesi.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/exam/sesi',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.sesi.index',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamSessionController@index',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamSessionController@index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.sesi.create' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/exam/sesi/create',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.sesi.create',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamSessionController@create',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamSessionController@create',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.sesi.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/exam/sesi',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.sesi.store',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamSessionController@store',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamSessionController@store',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.sesi.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/exam/sesi/{sesi}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.sesi.show',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamSessionController@show',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamSessionController@show',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.sesi.edit' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/exam/sesi/{sesi}/edit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.sesi.edit',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamSessionController@edit',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamSessionController@edit',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.sesi.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
        1 => 'PATCH',
      ),
      'uri' => 'cbt/admin/exam/sesi/{sesi}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.sesi.update',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamSessionController@update',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamSessionController@update',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.sesi.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/admin/exam/sesi/{sesi}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'as' => 'cbt.admin.exam.sesi.destroy',
        'uses' => 'App\\Http\\Controllers\\Exam\\ExamSessionController@destroy',
        'controller' => 'App\\Http\\Controllers\\Exam\\ExamSessionController@destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.sesi_siswa.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/exam/sesi-siswa',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Exam\\StudentAllocationController@index',
        'controller' => 'App\\Http\\Controllers\\Exam\\StudentAllocationController@index',
        'as' => 'cbt.admin.exam.sesi_siswa.index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.sesi_siswa.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/exam/sesi-siswa',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Exam\\StudentAllocationController@store',
        'controller' => 'App\\Http\\Controllers\\Exam\\StudentAllocationController@store',
        'as' => 'cbt.admin.exam.sesi_siswa.store',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.sesi_siswa.inline_save' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/exam/sesi-siswa/inline-save',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Exam\\StudentAllocationController@inlineSave',
        'controller' => 'App\\Http\\Controllers\\Exam\\StudentAllocationController@inlineSave',
        'as' => 'cbt.admin.exam.sesi_siswa.inline_save',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.sesi_siswa.auto' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/exam/sesi-siswa/auto',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Exam\\StudentAllocationController@autoAllocate',
        'controller' => 'App\\Http\\Controllers\\Exam\\StudentAllocationController@autoAllocate',
        'as' => 'cbt.admin.exam.sesi_siswa.auto',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.sesi_siswa.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/admin/exam/sesi-siswa/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Exam\\StudentAllocationController@destroy',
        'controller' => 'App\\Http\\Controllers\\Exam\\StudentAllocationController@destroy',
        'as' => 'cbt.admin.exam.sesi_siswa.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.pengawas_ruang.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/exam/pengawas-ruang',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Exam\\ProctorAllocationController@index',
        'controller' => 'App\\Http\\Controllers\\Exam\\ProctorAllocationController@index',
        'as' => 'cbt.admin.exam.pengawas_ruang.index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.pengawas_ruang.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/exam/pengawas-ruang',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Exam\\ProctorAllocationController@store',
        'controller' => 'App\\Http\\Controllers\\Exam\\ProctorAllocationController@store',
        'as' => 'cbt.admin.exam.pengawas_ruang.store',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.pengawas_ruang.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'cbt/admin/exam/pengawas-ruang/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Exam\\ProctorAllocationController@update',
        'controller' => 'App\\Http\\Controllers\\Exam\\ProctorAllocationController@update',
        'as' => 'cbt.admin.exam.pengawas_ruang.update',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.pengawas_ruang.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/admin/exam/pengawas-ruang/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Exam\\ProctorAllocationController@destroy',
        'controller' => 'App\\Http\\Controllers\\Exam\\ProctorAllocationController@destroy',
        'as' => 'cbt.admin.exam.pengawas_ruang.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.alokasi.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/exam/alokasi-waktu',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Exam\\AlokasiWaktuController@index',
        'controller' => 'App\\Http\\Controllers\\Exam\\AlokasiWaktuController@index',
        'as' => 'cbt.admin.exam.alokasi.index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.alokasi.save' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/exam/alokasi-waktu',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Exam\\AlokasiWaktuController@save',
        'controller' => 'App\\Http\\Controllers\\Exam\\AlokasiWaktuController@save',
        'as' => 'cbt.admin.exam.alokasi.save',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.nomor_peserta.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/exam/nomor-peserta',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Exam\\ParticipantNumberController@index',
        'controller' => 'App\\Http\\Controllers\\Exam\\ParticipantNumberController@index',
        'as' => 'cbt.admin.exam.nomor_peserta.index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.nomor_peserta.generate' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/exam/nomor-peserta/generate',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Exam\\ParticipantNumberController@generate',
        'controller' => 'App\\Http\\Controllers\\Exam\\ParticipantNumberController@generate',
        'as' => 'cbt.admin.exam.nomor_peserta.generate',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.exam.nomor_peserta.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'cbt/admin/exam/nomor-peserta/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Exam\\ParticipantNumberController@update',
        'controller' => 'App\\Http\\Controllers\\Exam\\ParticipantNumberController@update',
        'as' => 'cbt.admin.exam.nomor_peserta.update',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/exam',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.setting.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/setting',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\AppSettingController@index',
        'controller' => 'App\\Http\\Controllers\\AppSettingController@index',
        'as' => 'cbt.admin.setting.index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/setting',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.setting.update' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/setting',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin',
        ),
        'uses' => 'App\\Http\\Controllers\\AppSettingController@update',
        'controller' => 'App\\Http\\Controllers\\AppSettingController@update',
        'as' => 'cbt.admin.setting.update',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/setting',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.setting.upload' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/setting/upload',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin',
        ),
        'uses' => 'App\\Http\\Controllers\\AppSettingController@uploadAsset',
        'controller' => 'App\\Http\\Controllers\\AppSettingController@uploadAsset',
        'as' => 'cbt.admin.setting.upload',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/setting',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.setting.telegram_test' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/setting/telegram/test',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin',
        ),
        'uses' => 'App\\Http\\Controllers\\AppSettingController@telegramTest',
        'controller' => 'App\\Http\\Controllers\\AppSettingController@telegramTest',
        'as' => 'cbt.admin.setting.telegram_test',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/setting',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.setting.gemini_test' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/setting/gemini/test',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin',
        ),
        'uses' => 'App\\Http\\Controllers\\AppSettingController@geminiTest',
        'controller' => 'App\\Http\\Controllers\\AppSettingController@geminiTest',
        'as' => 'cbt.admin.setting.gemini_test',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/setting',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.backup.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/backup',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin',
        ),
        'uses' => 'App\\Http\\Controllers\\DatabaseBackupController@index',
        'controller' => 'App\\Http\\Controllers\\DatabaseBackupController@index',
        'as' => 'cbt.admin.backup.index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/backup',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.backup.create' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/backup',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin',
        ),
        'uses' => 'App\\Http\\Controllers\\DatabaseBackupController@create',
        'controller' => 'App\\Http\\Controllers\\DatabaseBackupController@create',
        'as' => 'cbt.admin.backup.create',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/backup',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.backup.download' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/backup/download/{filename}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin',
        ),
        'uses' => 'App\\Http\\Controllers\\DatabaseBackupController@download',
        'controller' => 'App\\Http\\Controllers\\DatabaseBackupController@download',
        'as' => 'cbt.admin.backup.download',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/backup',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.backup.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/admin/backup/{filename}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin',
        ),
        'uses' => 'App\\Http\\Controllers\\DatabaseBackupController@destroy',
        'controller' => 'App\\Http\\Controllers\\DatabaseBackupController@destroy',
        'as' => 'cbt.admin.backup.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/backup',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.backup.restore' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/backup/restore',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin',
        ),
        'uses' => 'App\\Http\\Controllers\\DatabaseBackupController@restore',
        'controller' => 'App\\Http\\Controllers\\DatabaseBackupController@restore',
        'as' => 'cbt.admin.backup.restore',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/backup',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.dapodik.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/dapodik',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\DapodikController@index',
        'controller' => 'App\\Http\\Controllers\\DapodikController@index',
        'as' => 'cbt.admin.dapodik.index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/dapodik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.dapodik.save_settings' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/dapodik/settings',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\DapodikController@saveSettings',
        'controller' => 'App\\Http\\Controllers\\DapodikController@saveSettings',
        'as' => 'cbt.admin.dapodik.save_settings',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/dapodik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.dapodik.test_connection' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/dapodik/test-connection',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\DapodikController@testConnection',
        'controller' => 'App\\Http\\Controllers\\DapodikController@testConnection',
        'as' => 'cbt.admin.dapodik.test_connection',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/dapodik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.dapodik.sync' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/dapodik/sync',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\DapodikController@sync',
        'controller' => 'App\\Http\\Controllers\\DapodikController@sync',
        'as' => 'cbt.admin.dapodik.sync',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/dapodik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.dapodik.logs.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/admin/dapodik/logs',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
          4 => 'cbt.role:admin',
        ),
        'uses' => 'App\\Http\\Controllers\\DapodikController@destroyLogs',
        'controller' => 'App\\Http\\Controllers\\DapodikController@destroyLogs',
        'as' => 'cbt.admin.dapodik.logs.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/dapodik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.admin.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/users/admin',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserAdminController@index',
        'controller' => 'App\\Http\\Controllers\\User\\UserAdminController@index',
        'as' => 'cbt.admin.users.admin.index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.admin.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/admin',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserAdminController@store',
        'controller' => 'App\\Http\\Controllers\\User\\UserAdminController@store',
        'as' => 'cbt.admin.users.admin.store',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.admin.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'cbt/admin/users/admin/{user}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserAdminController@update',
        'controller' => 'App\\Http\\Controllers\\User\\UserAdminController@update',
        'as' => 'cbt.admin.users.admin.update',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.admin.toggle_status' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/admin/{user}/toggle-status',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserAdminController@toggleStatus',
        'controller' => 'App\\Http\\Controllers\\User\\UserAdminController@toggleStatus',
        'as' => 'cbt.admin.users.admin.toggle_status',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.admin.change_password' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/admin/{user}/change-password',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserAdminController@changePassword',
        'controller' => 'App\\Http\\Controllers\\User\\UserAdminController@changePassword',
        'as' => 'cbt.admin.users.admin.change_password',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.admin.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/admin/users/admin/{user}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserAdminController@destroy',
        'controller' => 'App\\Http\\Controllers\\User\\UserAdminController@destroy',
        'as' => 'cbt.admin.users.admin.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.guru.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/users/guru',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserGuruController@index',
        'controller' => 'App\\Http\\Controllers\\User\\UserGuruController@index',
        'as' => 'cbt.admin.users.guru.index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.guru.activate' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/guru/activate/{teacher}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserGuruController@activateTeacher',
        'controller' => 'App\\Http\\Controllers\\User\\UserGuruController@activateTeacher',
        'as' => 'cbt.admin.users.guru.activate',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.guru.toggle_status' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/guru/{user}/toggle-status',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserGuruController@toggleStatus',
        'controller' => 'App\\Http\\Controllers\\User\\UserGuruController@toggleStatus',
        'as' => 'cbt.admin.users.guru.toggle_status',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.guru.reset_login' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/guru/{user}/reset-login',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserGuruController@resetLogin',
        'controller' => 'App\\Http\\Controllers\\User\\UserGuruController@resetLogin',
        'as' => 'cbt.admin.users.guru.reset_login',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.guru.reset_password' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/guru/{user}/reset-password',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserGuruController@resetPassword',
        'controller' => 'App\\Http\\Controllers\\User\\UserGuruController@resetPassword',
        'as' => 'cbt.admin.users.guru.reset_password',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.guru.batch_activate' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/guru/batch-activate',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserGuruController@batchActivate',
        'controller' => 'App\\Http\\Controllers\\User\\UserGuruController@batchActivate',
        'as' => 'cbt.admin.users.guru.batch_activate',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.siswa.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/users/siswa',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserSiswaController@index',
        'controller' => 'App\\Http\\Controllers\\User\\UserSiswaController@index',
        'as' => 'cbt.admin.users.siswa.index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.siswa.activate' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/siswa/activate/{student}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserSiswaController@activateStudent',
        'controller' => 'App\\Http\\Controllers\\User\\UserSiswaController@activateStudent',
        'as' => 'cbt.admin.users.siswa.activate',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.siswa.toggle_status' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/siswa/{user}/toggle-status',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserSiswaController@toggleStatus',
        'controller' => 'App\\Http\\Controllers\\User\\UserSiswaController@toggleStatus',
        'as' => 'cbt.admin.users.siswa.toggle_status',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.siswa.reset_login' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/siswa/{user}/reset-login',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserSiswaController@resetLogin',
        'controller' => 'App\\Http\\Controllers\\User\\UserSiswaController@resetLogin',
        'as' => 'cbt.admin.users.siswa.reset_login',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.siswa.reset_password' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/siswa/{user}/reset-password',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserSiswaController@resetPassword',
        'controller' => 'App\\Http\\Controllers\\User\\UserSiswaController@resetPassword',
        'as' => 'cbt.admin.users.siswa.reset_password',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.siswa.batch_activate' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/siswa/batch-activate',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserSiswaController@batchActivate',
        'controller' => 'App\\Http\\Controllers\\User\\UserSiswaController@batchActivate',
        'as' => 'cbt.admin.users.siswa.batch_activate',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.siswa.batch_reset_login' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/siswa/batch-reset-login',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserSiswaController@batchResetLogin',
        'controller' => 'App\\Http\\Controllers\\User\\UserSiswaController@batchResetLogin',
        'as' => 'cbt.admin.users.siswa.batch_reset_login',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.panitia.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/users/panitia',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserPanitiaController@index',
        'controller' => 'App\\Http\\Controllers\\User\\UserPanitiaController@index',
        'as' => 'cbt.admin.users.panitia.index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.panitia.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/panitia',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserPanitiaController@store',
        'controller' => 'App\\Http\\Controllers\\User\\UserPanitiaController@store',
        'as' => 'cbt.admin.users.panitia.store',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.panitia.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'cbt/admin/users/panitia/{user}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserPanitiaController@update',
        'controller' => 'App\\Http\\Controllers\\User\\UserPanitiaController@update',
        'as' => 'cbt.admin.users.panitia.update',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.panitia.toggle_status' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/panitia/{user}/toggle-status',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserPanitiaController@toggleStatus',
        'controller' => 'App\\Http\\Controllers\\User\\UserPanitiaController@toggleStatus',
        'as' => 'cbt.admin.users.panitia.toggle_status',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.panitia.reset_login' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/panitia/{user}/reset-login',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserPanitiaController@resetLogin',
        'controller' => 'App\\Http\\Controllers\\User\\UserPanitiaController@resetLogin',
        'as' => 'cbt.admin.users.panitia.reset_login',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.panitia.change_password' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/users/panitia/{user}/change-password',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserPanitiaController@changePassword',
        'controller' => 'App\\Http\\Controllers\\User\\UserPanitiaController@changePassword',
        'as' => 'cbt.admin.users.panitia.change_password',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.users.panitia.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/admin/users/panitia/{user}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\User\\UserPanitiaController@destroy',
        'controller' => 'App\\Http\\Controllers\\User\\UserPanitiaController@destroy',
        'as' => 'cbt.admin.users.panitia.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/users',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.generated::HSfUvLmhDTb53DyF' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/datatahun',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:59:"fn () => \\redirect()->route(\'cbt.admin.master.tahun.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"0000000000000fd40000000000000000";}}',
        'as' => 'cbt.admin.generated::HSfUvLmhDTb53DyF',
        'namespace' => NULL,
        'prefix' => 'cbt/admin',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.generated::5xSdR7YhAiXJ2AVa' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/useradmin',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:58:"fn () => \\redirect()->route(\'cbt.admin.users.admin.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"0000000000000fd60000000000000000";}}',
        'as' => 'cbt.admin.generated::5xSdR7YhAiXJ2AVa',
        'namespace' => NULL,
        'prefix' => 'cbt/admin',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.generated::oEgDAL2n8xt445iO' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/userguru',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:57:"fn () => \\redirect()->route(\'cbt.admin.users.guru.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"0000000000000fd80000000000000000";}}',
        'as' => 'cbt.admin.generated::oEgDAL2n8xt445iO',
        'namespace' => NULL,
        'prefix' => 'cbt/admin',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.generated::HvnZs2qpvXqS2F3R' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/usersiswa',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:58:"fn () => \\redirect()->route(\'cbt.admin.users.siswa.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"0000000000000fda0000000000000000";}}',
        'as' => 'cbt.admin.generated::HvnZs2qpvXqS2F3R',
        'namespace' => NULL,
        'prefix' => 'cbt/admin',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.generated::EsvHISMOVDKd6cs8' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/userpanitia',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:60:"fn () => \\redirect()->route(\'cbt.admin.users.panitia.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"0000000000000fdc0000000000000000";}}',
        'as' => 'cbt.admin.generated::EsvHISMOVDKd6cs8',
        'namespace' => NULL,
        'prefix' => 'cbt/admin',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cleanup.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/cleanup',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin',
        ),
        'uses' => 'App\\Http\\Controllers\\DataCleanupController@index',
        'controller' => 'App\\Http\\Controllers\\DataCleanupController@index',
        'as' => 'cbt.admin.cleanup.index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/cleanup',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.cleanup.execute' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/cleanup/execute',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin',
        ),
        'uses' => 'App\\Http\\Controllers\\DataCleanupController@cleanup',
        'controller' => 'App\\Http\\Controllers\\DataCleanupController@cleanup',
        'as' => 'cbt.admin.cleanup.execute',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/cleanup',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.logs.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/logs',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\AuditLogController@index',
        'controller' => 'App\\Http\\Controllers\\AuditLogController@index',
        'as' => 'cbt.admin.logs.index',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/logs',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.logs.get_log' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/admin/logs/get-log',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\AuditLogController@getLog',
        'controller' => 'App\\Http\\Controllers\\AuditLogController@getLog',
        'as' => 'cbt.admin.logs.get_log',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/logs',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.logs.clear' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/admin/logs/clear',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\AuditLogController@clear',
        'controller' => 'App\\Http\\Controllers\\AuditLogController@clear',
        'as' => 'cbt.admin.logs.clear',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/logs',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.logs.hapus_log' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
        1 => 'DELETE',
      ),
      'uri' => 'cbt/admin/logs/hapuslog/{id?}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\AuditLogController@hapusLog',
        'controller' => 'App\\Http\\Controllers\\AuditLogController@hapusLog',
        'as' => 'cbt.admin.logs.hapus_log',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/logs',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.logs.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/admin/logs/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\AuditLogController@destroy',
        'controller' => 'App\\Http\\Controllers\\AuditLogController@destroy',
        'as' => 'cbt.admin.logs.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/admin/logs',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.pengumuman.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/pengumuman',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'App\\Http\\Controllers\\PengumumanController@index',
        'controller' => 'App\\Http\\Controllers\\PengumumanController@index',
        'as' => 'cbt.pengumuman.index',
        'namespace' => NULL,
        'prefix' => 'cbt/pengumuman',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.pengumuman.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/pengumuman',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'App\\Http\\Controllers\\PengumumanController@store',
        'controller' => 'App\\Http\\Controllers\\PengumumanController@store',
        'as' => 'cbt.pengumuman.store',
        'namespace' => NULL,
        'prefix' => 'cbt/pengumuman',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.pengumuman.getComments' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/pengumuman/getComments',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'App\\Http\\Controllers\\PengumumanController@getComments',
        'controller' => 'App\\Http\\Controllers\\PengumumanController@getComments',
        'as' => 'cbt.pengumuman.getComments',
        'namespace' => NULL,
        'prefix' => 'cbt/pengumuman',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.pengumuman.search_users' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/pengumuman/search-users',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'App\\Http\\Controllers\\PengumumanController@searchUsers',
        'controller' => 'App\\Http\\Controllers\\PengumumanController@searchUsers',
        'as' => 'cbt.pengumuman.search_users',
        'namespace' => NULL,
        'prefix' => 'cbt/pengumuman',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.pengumuman.komentar' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/pengumuman/komentar',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'App\\Http\\Controllers\\PengumumanController@saveKomentar',
        'controller' => 'App\\Http\\Controllers\\PengumumanController@saveKomentar',
        'as' => 'cbt.pengumuman.komentar',
        'namespace' => NULL,
        'prefix' => 'cbt/pengumuman',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.pengumuman.balasan' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/pengumuman/balasan',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'App\\Http\\Controllers\\PengumumanController@saveBalasan',
        'controller' => 'App\\Http\\Controllers\\PengumumanController@saveBalasan',
        'as' => 'cbt.pengumuman.balasan',
        'namespace' => NULL,
        'prefix' => 'cbt/pengumuman',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.pengumuman.toggleLike' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/pengumuman/toggleLike',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'App\\Http\\Controllers\\PengumumanController@toggleLike',
        'controller' => 'App\\Http\\Controllers\\PengumumanController@toggleLike',
        'as' => 'cbt.pengumuman.toggleLike',
        'namespace' => NULL,
        'prefix' => 'cbt/pengumuman',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.pengumuman.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/pengumuman/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'App\\Http\\Controllers\\PengumumanController@show',
        'controller' => 'App\\Http\\Controllers\\PengumumanController@show',
        'as' => 'cbt.pengumuman.show',
        'namespace' => NULL,
        'prefix' => 'cbt/pengumuman',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.pengumuman.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'cbt/pengumuman/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'App\\Http\\Controllers\\PengumumanController@update',
        'controller' => 'App\\Http\\Controllers\\PengumumanController@update',
        'as' => 'cbt.pengumuman.update',
        'namespace' => NULL,
        'prefix' => 'cbt/pengumuman',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.pengumuman.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/pengumuman/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'App\\Http\\Controllers\\PengumumanController@destroy',
        'controller' => 'App\\Http\\Controllers\\PengumumanController@destroy',
        'as' => 'cbt.pengumuman.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/pengumuman',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.status.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/status',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@index',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@index',
        'as' => 'cbt.status.index',
        'namespace' => NULL,
        'prefix' => 'cbt/status',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.status.data' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/status/data',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@getStatusSiswa',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@getStatusSiswa',
        'as' => 'cbt.status.data',
        'namespace' => NULL,
        'prefix' => 'cbt/status',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.status.tgl_jadwal' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/status/tgl-jadwal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@getTglJadwalUjian',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@getTglJadwalUjian',
        'as' => 'cbt.status.tgl_jadwal',
        'namespace' => NULL,
        'prefix' => 'cbt/status',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.status.jadwal_kelas' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/status/jadwal-kelas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@getJadwalKelas',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@getJadwalKelas',
        'as' => 'cbt.status.jadwal_kelas',
        'namespace' => NULL,
        'prefix' => 'cbt/status',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.status.apply_action' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/status/apply-action',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@applyAction',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@applyAction',
        'as' => 'cbt.status.apply_action',
        'namespace' => NULL,
        'prefix' => 'cbt/status',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.status.reset_login' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/status/reset-login',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@resetLogin',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@resetLogin',
        'as' => 'cbt.status.reset_login',
        'namespace' => NULL,
        'prefix' => 'cbt/status',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.status.reset_waktu' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/status/reset-waktu',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@resetWaktu',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@resetWaktu',
        'as' => 'cbt.status.reset_waktu',
        'namespace' => NULL,
        'prefix' => 'cbt/status',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.status.reset_timer' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/status/reset-timer',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@resetTimer',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@resetTimer',
        'as' => 'cbt.status.reset_timer',
        'namespace' => NULL,
        'prefix' => 'cbt/status',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.status.siswa_ujian' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/status/siswa-ujian',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@getSiswaUjian',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@getSiswaUjian',
        'as' => 'cbt.status.siswa_ujian',
        'namespace' => NULL,
        'prefix' => 'cbt/status',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.status.siswa_belum' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/status/siswa-belum',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@getSiswaBelumUjian',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@getSiswaBelumUjian',
        'as' => 'cbt.status.siswa_belum',
        'namespace' => NULL,
        'prefix' => 'cbt/status',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.status.live_stats' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/status/live-stats',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@getLiveStats',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@getLiveStats',
        'as' => 'cbt.status.live_stats',
        'namespace' => NULL,
        'prefix' => 'cbt/status',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.siswa.dashboard' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/siswa',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@dashboard',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@dashboard',
        'as' => 'cbt.siswa.dashboard',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.siswa.jadwal' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/siswa/jadwal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@jadwal',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@jadwal',
        'as' => 'cbt.siswa.jadwal',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.siswa.nilai' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/siswa/nilai',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@nilai',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@nilai',
        'as' => 'cbt.siswa.nilai',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.prepare_konfirmasi' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/konfirmasi/siapkan',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@prepareKonfirmasi',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@prepareKonfirmasi',
        'as' => 'cbt.prepare_konfirmasi',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.view_konfirmasi_aktif' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/konfirmasi',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@showActiveKonfirmasi',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@showActiveKonfirmasi',
        'as' => 'cbt.view_konfirmasi_aktif',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.view_konfirmasi' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/konfirmasi/{scheduleId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@showKonfirmasi',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@showKonfirmasi',
        'as' => 'cbt.view_konfirmasi',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.view_ujian_aktif' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/ujian',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@showActiveUjian',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@showActiveUjian',
        'as' => 'cbt.view_ujian_aktif',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.view_ujian' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/ujian/{attemptId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@showUjian',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@showUjian',
        'as' => 'cbt.view_ujian',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.view_hasil_aktif' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/hasil',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@showActiveHasil',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@showActiveHasil',
        'as' => 'cbt.view_hasil_aktif',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.view_hasil' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/hasil/{attemptId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@showHasil',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@showHasil',
        'as' => 'cbt.view_hasil',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.start' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/start',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
          4 => 'throttle:30,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\StudentExamController@start',
        'controller' => '\\App\\Http\\Controllers\\StudentExamController@start',
        'as' => 'cbt.start',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.ttd_siswa' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/ttd/{attemptId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@tandaTangan',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@tandaTangan',
        'as' => 'cbt.ttd_siswa',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'attemptId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/attempts/{attemptId}/questions/{questionId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
          4 => 'throttle:120,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\StudentExamController@getQuestion',
        'controller' => '\\App\\Http\\Controllers\\StudentExamController@getQuestion',
        'as' => 'cbt.question',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.save_answer' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/save-answer',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
          4 => 'throttle:60,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\StudentExamController@saveAnswer',
        'controller' => '\\App\\Http\\Controllers\\StudentExamController@saveAnswer',
        'as' => 'cbt.save_answer',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.save_answers_batch' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/save-answers-batch',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
          4 => 'throttle:30,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\StudentExamController@saveAnswersBatch',
        'controller' => '\\App\\Http\\Controllers\\StudentExamController@saveAnswersBatch',
        'as' => 'cbt.save_answers_batch',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.toggle_ragu' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/toggle-ragu',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
          4 => 'throttle:30,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\StudentExamController@toggleRagu',
        'controller' => '\\App\\Http\\Controllers\\StudentExamController@toggleRagu',
        'as' => 'cbt.toggle_ragu',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.log_violation' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/log-violation',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
          4 => 'throttle:60,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\StudentExamController@logViolation',
        'controller' => '\\App\\Http\\Controllers\\StudentExamController@logViolation',
        'as' => 'cbt.log_violation',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.leavecbt' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/leavecbt',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
          4 => 'throttle:60,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\StudentExamController@leavecbt',
        'controller' => '\\App\\Http\\Controllers\\StudentExamController@leavecbt',
        'as' => 'cbt.leavecbt',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.save_signature' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/save-signature',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
          4 => 'throttle:30,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\StudentExamController@saveSignature',
        'controller' => '\\App\\Http\\Controllers\\StudentExamController@saveSignature',
        'as' => 'cbt.save_signature',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.absensi' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/absensi',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@absensi',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@absensi',
        'as' => 'cbt.absensi',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.remedial.check' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/remedial/check',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
          4 => 'throttle:30,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\StudentExamController@cekRemedial',
        'controller' => '\\App\\Http\\Controllers\\StudentExamController@cekRemedial',
        'as' => 'cbt.remedial.check',
        'namespace' => NULL,
        'prefix' => 'cbt/remedial',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.remedial.start' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/remedial/start',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
          4 => 'throttle:30,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\StudentExamController@mulaiRemedial',
        'controller' => '\\App\\Http\\Controllers\\StudentExamController@mulaiRemedial',
        'as' => 'cbt.remedial.start',
        'namespace' => NULL,
        'prefix' => 'cbt/remedial',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.remedial.questions' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/remedial/questions',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
          4 => 'throttle:120,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\StudentExamController@getSoalRemedial',
        'controller' => '\\App\\Http\\Controllers\\StudentExamController@getSoalRemedial',
        'as' => 'cbt.remedial.questions',
        'namespace' => NULL,
        'prefix' => 'cbt/remedial',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.remedial.save_answer' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/remedial/save-answer',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
          4 => 'throttle:60,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\StudentExamController@saveJawabanRemedial',
        'controller' => '\\App\\Http\\Controllers\\StudentExamController@saveJawabanRemedial',
        'as' => 'cbt.remedial.save_answer',
        'namespace' => NULL,
        'prefix' => 'cbt/remedial',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.remedial.finish' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/remedial/finish',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
          4 => 'throttle:30,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\StudentExamController@selesaiRemedial',
        'controller' => '\\App\\Http\\Controllers\\StudentExamController@selesaiRemedial',
        'as' => 'cbt.remedial.finish',
        'namespace' => NULL,
        'prefix' => 'cbt/remedial',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.finish' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/attempts/{attemptId}/finish',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
          4 => 'throttle:30,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\StudentExamController@finish',
        'controller' => '\\App\\Http\\Controllers\\StudentExamController@finish',
        'as' => 'cbt.finish',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.attempt_status' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/attempts/{attemptId}/status',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
          4 => 'throttle:60,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\StudentExamController@attemptStatus',
        'controller' => '\\App\\Http\\Controllers\\StudentExamController@attemptStatus',
        'as' => 'cbt.attempt_status',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.fullscreen_timeout_block' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/attempts/{attemptId}/fullscreen-timeout-block',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
          4 => 'throttle:20,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\StudentExamController@fullscreenTimeoutBlock',
        'controller' => '\\App\\Http\\Controllers\\StudentExamController@fullscreenTimeoutBlock',
        'as' => 'cbt.fullscreen_timeout_block',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik_siswa.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik-siswa',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikSiswaController@index',
        'controller' => 'App\\Http\\Controllers\\PraktikSiswaController@index',
        'as' => 'cbt.praktik_siswa.index',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik-siswa',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik_siswa.konfirmasi' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik-siswa/{praktikId}/konfirmasi',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikSiswaController@konfirmasi',
        'controller' => 'App\\Http\\Controllers\\PraktikSiswaController@konfirmasi',
        'as' => 'cbt.praktik_siswa.konfirmasi',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik-siswa',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'praktikId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik_siswa.mulai' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/praktik-siswa/mulai',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikSiswaController@mulai',
        'controller' => 'App\\Http\\Controllers\\PraktikSiswaController@mulai',
        'as' => 'cbt.praktik_siswa.mulai',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik-siswa',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik_siswa.ujian' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik-siswa/{praktikId}/mengerjakan',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikSiswaController@ujian',
        'controller' => 'App\\Http\\Controllers\\PraktikSiswaController@ujian',
        'as' => 'cbt.praktik_siswa.ujian',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik-siswa',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'praktikId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik_siswa.hasil' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik-siswa/{praktikId}/hasil',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikSiswaController@hasil',
        'controller' => 'App\\Http\\Controllers\\PraktikSiswaController@hasil',
        'as' => 'cbt.praktik_siswa.hasil',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik-siswa',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'praktikId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik_siswa.waktu' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik-siswa/{praktikId}/waktu',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
          3 => 'throttle:30,1',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikSiswaController@waktu',
        'controller' => 'App\\Http\\Controllers\\PraktikSiswaController@waktu',
        'as' => 'cbt.praktik_siswa.waktu',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik-siswa',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'praktikId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik_siswa.submit' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/praktik-siswa/{praktikId}/submit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
          3 => 'throttle:20,1',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikSiswaController@submit',
        'controller' => 'App\\Http\\Controllers\\PraktikSiswaController@submit',
        'as' => 'cbt.praktik_siswa.submit',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik-siswa',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'praktikId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik_siswa.auto_submit' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/praktik-siswa/{praktikId}/auto-submit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
          3 => 'throttle:20,1',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikSiswaController@autoSubmit',
        'controller' => 'App\\Http\\Controllers\\PraktikSiswaController@autoSubmit',
        'as' => 'cbt.praktik_siswa.auto_submit',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik-siswa',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'praktikId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik_siswa.draft' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/praktik-siswa/draft',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
          3 => 'throttle:60,1',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikSiswaController@saveDraft',
        'controller' => 'App\\Http\\Controllers\\PraktikSiswaController@saveDraft',
        'as' => 'cbt.praktik_siswa.draft',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik-siswa',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik_siswa.berkas.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/praktik-siswa/berkas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
          3 => 'throttle:20,1',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikSiswaController@unggahBerkas',
        'controller' => 'App\\Http\\Controllers\\PraktikSiswaController@unggahBerkas',
        'as' => 'cbt.praktik_siswa.berkas.store',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik-siswa',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik_siswa.berkas.hapus' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/praktik-siswa/berkas/{fileId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
          3 => 'throttle:20,1',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikSiswaController@hapusBerkas',
        'controller' => 'App\\Http\\Controllers\\PraktikSiswaController@hapusBerkas',
        'as' => 'cbt.praktik_siswa.berkas.hapus',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik-siswa',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'fileId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik_siswa.aktivitas' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/praktik-siswa/aktivitas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
          3 => 'throttle:120,1',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikSiswaController@aktivitas',
        'controller' => 'App\\Http\\Controllers\\PraktikSiswaController@aktivitas',
        'as' => 'cbt.praktik_siswa.aktivitas',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik-siswa',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.profil.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/profil',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ProfilController@index',
        'controller' => 'App\\Http\\Controllers\\ProfilController@index',
        'as' => 'cbt.profil.index',
        'namespace' => NULL,
        'prefix' => 'cbt/profil',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.profil.identitas' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/profil/identitas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'throttle:20,1',
        ),
        'uses' => 'App\\Http\\Controllers\\ProfilController@identitas',
        'controller' => 'App\\Http\\Controllers\\ProfilController@identitas',
        'as' => 'cbt.profil.identitas',
        'namespace' => NULL,
        'prefix' => 'cbt/profil',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.profil.akun' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/profil/akun',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'throttle:5,1',
        ),
        'uses' => 'App\\Http\\Controllers\\ProfilController@akun',
        'controller' => 'App\\Http\\Controllers\\ProfilController@akun',
        'as' => 'cbt.profil.akun',
        'namespace' => NULL,
        'prefix' => 'cbt/profil',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.profil.foto.unggah' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/profil/foto',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'throttle:10,1',
        ),
        'uses' => 'App\\Http\\Controllers\\ProfilController@unggahFoto',
        'controller' => 'App\\Http\\Controllers\\ProfilController@unggahFoto',
        'as' => 'cbt.profil.foto.unggah',
        'namespace' => NULL,
        'prefix' => 'cbt/profil',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.profil.foto.hapus' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/profil/foto',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'throttle:10,1',
        ),
        'uses' => 'App\\Http\\Controllers\\ProfilController@hapusFoto',
        'controller' => 'App\\Http\\Controllers\\ProfilController@hapusFoto',
        'as' => 'cbt.profil.foto.hapus',
        'namespace' => NULL,
        'prefix' => 'cbt/profil',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.profil.tanda_tangan' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/profil/tanda-tangan',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'throttle:10,1',
        ),
        'uses' => 'App\\Http\\Controllers\\ProfilController@tandaTangan',
        'controller' => 'App\\Http\\Controllers\\ProfilController@tandaTangan',
        'as' => 'cbt.profil.tanda_tangan',
        'namespace' => NULL,
        'prefix' => 'cbt/profil',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.profil.kunci_gemini' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/profil/kunci-gemini',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
          3 => 'throttle:5,1',
        ),
        'uses' => 'App\\Http\\Controllers\\ProfilController@kunciGemini',
        'controller' => 'App\\Http\\Controllers\\ProfilController@kunciGemini',
        'as' => 'cbt.profil.kunci_gemini',
        'namespace' => NULL,
        'prefix' => 'cbt/profil',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.panduan.pengawas' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/panduan/pengawas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\PanduanController@pengawas',
        'controller' => 'App\\Http\\Controllers\\PanduanController@pengawas',
        'as' => 'cbt.panduan.pengawas',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.akun_siswa.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/siswa/akun',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\AkunSiswaController@index',
        'controller' => 'App\\Http\\Controllers\\AkunSiswaController@index',
        'as' => 'cbt.akun_siswa.index',
        'namespace' => NULL,
        'prefix' => 'cbt/siswa/akun',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.akun_siswa.update' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/siswa/akun',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
          3 => 'throttle:5,1',
        ),
        'uses' => 'App\\Http\\Controllers\\AkunSiswaController@update',
        'controller' => 'App\\Http\\Controllers\\AkunSiswaController@update',
        'as' => 'cbt.akun_siswa.update',
        'namespace' => NULL,
        'prefix' => 'cbt/siswa/akun',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.akun_siswa.update_profile' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/siswa/akun/profile',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
          3 => 'throttle:10,1',
        ),
        'uses' => 'App\\Http\\Controllers\\AkunSiswaController@updateProfile',
        'controller' => 'App\\Http\\Controllers\\AkunSiswaController@updateProfile',
        'as' => 'cbt.akun_siswa.update_profile',
        'namespace' => NULL,
        'prefix' => 'cbt/siswa/akun',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.proctor.monitor' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/proctor/monitor/{scheduleId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ProctorController@getMonitorStatus',
        'controller' => 'App\\Http\\Controllers\\ProctorController@getMonitorStatus',
        'as' => 'cbt.proctor.monitor',
        'namespace' => NULL,
        'prefix' => 'cbt/proctor',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.proctor.live_stats' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/proctor/live-stats',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ProctorController@liveStats',
        'controller' => 'App\\Http\\Controllers\\ProctorController@liveStats',
        'as' => 'cbt.proctor.live_stats',
        'namespace' => NULL,
        'prefix' => 'cbt/proctor',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.proctor.reset_login' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/proctor/attempts/{attemptId}/reset-login',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ProctorController@resetLogin',
        'controller' => 'App\\Http\\Controllers\\ProctorController@resetLogin',
        'as' => 'cbt.proctor.reset_login',
        'namespace' => NULL,
        'prefix' => 'cbt/proctor',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.proctor.add_time' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/proctor/attempts/{attemptId}/add-time',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ProctorController@tambahWaktu',
        'controller' => 'App\\Http\\Controllers\\ProctorController@tambahWaktu',
        'as' => 'cbt.proctor.add_time',
        'namespace' => NULL,
        'prefix' => 'cbt/proctor',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.proctor.reset_timer' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/proctor/attempts/{attemptId}/reset-timer',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ProctorController@resetTimer',
        'controller' => 'App\\Http\\Controllers\\ProctorController@resetTimer',
        'as' => 'cbt.proctor.reset_timer',
        'namespace' => NULL,
        'prefix' => 'cbt/proctor',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.proctor.unblock' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/proctor/attempts/{attemptId}/unblock',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ProctorController@bukaKunci',
        'controller' => 'App\\Http\\Controllers\\ProctorController@bukaKunci',
        'as' => 'cbt.proctor.unblock',
        'namespace' => NULL,
        'prefix' => 'cbt/proctor',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.proctor.force_finish' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/proctor/attempts/{attemptId}/force-finish',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ProctorController@paksaSelesai',
        'controller' => 'App\\Http\\Controllers\\ProctorController@paksaSelesai',
        'as' => 'cbt.proctor.force_finish',
        'namespace' => NULL,
        'prefix' => 'cbt/proctor',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.proctor.retake' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/proctor/attempts/{attemptId}/retake',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ProctorController@ulangUjian',
        'controller' => 'App\\Http\\Controllers\\ProctorController@ulangUjian',
        'as' => 'cbt.proctor.retake',
        'namespace' => NULL,
        'prefix' => 'cbt/proctor',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.kartu_peserta' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/kartu-peserta',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\DocumentController@printKartuPeserta',
        'controller' => 'App\\Http\\Controllers\\DocumentController@printKartuPeserta',
        'as' => 'cbt.documents.kartu_peserta',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.daftar_hadir' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/daftar-hadir/{scheduleId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\DocumentController@printDaftarHadir',
        'controller' => 'App\\Http\\Controllers\\DocumentController@printDaftarHadir',
        'as' => 'cbt.documents.daftar_hadir',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.berita_acara' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/berita-acara/{scheduleId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\DocumentController@printBeritaAcara',
        'controller' => 'App\\Http\\Controllers\\DocumentController@printBeritaAcara',
        'as' => 'cbt.documents.berita_acara',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.kartu_meja' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/kartu-meja/{scheduleId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\DocumentController@printKartuMeja',
        'controller' => 'App\\Http\\Controllers\\DocumentController@printKartuMeja',
        'as' => 'cbt.documents.kartu_meja',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.pakta_integritas' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/pakta-integritas/{scheduleId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\DocumentController@printPaktaIntegritas',
        'controller' => 'App\\Http\\Controllers\\DocumentController@printPaktaIntegritas',
        'as' => 'cbt.documents.pakta_integritas',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.kartu_pengawas' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/kartu-pengawas/{scheduleId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\DocumentController@printKartuPengawas',
        'controller' => 'App\\Http\\Controllers\\DocumentController@printKartuPengawas',
        'as' => 'cbt.documents.kartu_pengawas',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.peserta_ujian' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/peserta-ujian/{scheduleId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\DocumentController@printPesertaUjian',
        'controller' => 'App\\Http\\Controllers\\DocumentController@printPesertaUjian',
        'as' => 'cbt.documents.peserta_ujian',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.kartu_meja_peserta' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/kartu-meja-peserta',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\DocumentController@printKartuMejaPeserta',
        'controller' => 'App\\Http\\Controllers\\DocumentController@printKartuMejaPeserta',
        'as' => 'cbt.documents.kartu_meja_peserta',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.pakta_diri' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/pakta-diri',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\DocumentController@printPaktaDiri',
        'controller' => 'App\\Http\\Controllers\\DocumentController@printPaktaDiri',
        'as' => 'cbt.documents.pakta_diri',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.kartu_pengawas_pilih' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/kartu-pengawas-pilih',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\DocumentController@printKartuPengawasPilih',
        'controller' => 'App\\Http\\Controllers\\DocumentController@printKartuPengawasPilih',
        'as' => 'cbt.documents.kartu_pengawas_pilih',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.jadwal_pengawas' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/jadwal-pengawas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\DocumentController@printJadwalPengawas',
        'controller' => 'App\\Http\\Controllers\\DocumentController@printJadwalPengawas',
        'as' => 'cbt.documents.jadwal_pengawas',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.referensi.kelas' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/referensi/kelas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\DocumentController@referensiKelas',
        'controller' => 'App\\Http\\Controllers\\DocumentController@referensiKelas',
        'as' => 'cbt.documents.referensi.kelas',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.referensi.siswa' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/referensi/siswa',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\DocumentController@referensiSiswa',
        'controller' => 'App\\Http\\Controllers\\DocumentController@referensiSiswa',
        'as' => 'cbt.documents.referensi.siswa',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/laporan',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@index',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@index',
        'as' => 'cbt.laporan.index',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.harian' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/laporan/harian',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@harian',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@harian',
        'as' => 'cbt.laporan.harian',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.harian.data' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/laporan/harian/data',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@harianData',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@harianData',
        'as' => 'cbt.laporan.harian.data',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.harian.cetak' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/laporan/harian/cetak',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@cetakHarian',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@cetakHarian',
        'as' => 'cbt.laporan.harian.cetak',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.referensi.jadwal' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/laporan/referensi/jadwal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@jadwalPadaTanggal',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@jadwalPadaTanggal',
        'as' => 'cbt.laporan.referensi.jadwal',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.referensi.ruang_sesi' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/laporan/referensi/ruang-sesi/{scheduleId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@ruangSesiPadaJadwal',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@ruangSesiPadaJadwal',
        'as' => 'cbt.laporan.referensi.ruang_sesi',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.referensi.roster' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/laporan/referensi/roster',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@rosterSesi',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@rosterSesi',
        'as' => 'cbt.laporan.referensi.roster',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.upload' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/laporan/unggah',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@upload',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@upload',
        'as' => 'cbt.laporan.upload',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.berita_acara.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/laporan/berita-acara',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@storeBeritaAcara',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@storeBeritaAcara',
        'as' => 'cbt.laporan.berita_acara.store',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.berita_acara.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'cbt/laporan/berita-acara/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@updateBeritaAcara',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@updateBeritaAcara',
        'as' => 'cbt.laporan.berita_acara.update',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.pakta.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/laporan/pakta-integritas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@storePakta',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@storePakta',
        'as' => 'cbt.laporan.pakta.store',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.pakta.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'cbt/laporan/pakta-integritas/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@updatePakta',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@updatePakta',
        'as' => 'cbt.laporan.pakta.update',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/laporan/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@show',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@show',
        'as' => 'cbt.laporan.show',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.cetak' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/laporan/{id}/cetak',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@cetak',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@cetak',
        'as' => 'cbt.laporan.cetak',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.approve' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/laporan/{id}/setujui',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@approve',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@approve',
        'as' => 'cbt.laporan.approve',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.reject' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/laporan/{id}/tolak',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@reject',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@reject',
        'as' => 'cbt.laporan.reject',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.laporan.delete' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/laporan/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamReportController@delete',
        'controller' => 'App\\Http\\Controllers\\ExamReportController@delete',
        'as' => 'cbt.laporan.delete',
        'namespace' => NULL,
        'prefix' => 'cbt/laporan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/question-banks',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@index',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@index',
        'as' => 'cbt.question_banks.index',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.create' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/question-banks/create',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@createView',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@createView',
        'as' => 'cbt.question_banks.create',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@store',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@store',
        'as' => 'cbt.question_banks.store',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.cleanup' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/question-banks/cleanup',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@cleanupView',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@cleanupView',
        'as' => 'cbt.question_banks.cleanup',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.cleanup.do' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/cleanup/do',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@cleanupDo',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@cleanupDo',
        'as' => 'cbt.question_banks.cleanup.do',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.bulk_delete' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/bulk-delete',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@bulkDelete',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@bulkDelete',
        'as' => 'cbt.question_banks.bulk_delete',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.restore_backup' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/restore',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@restoreBackup',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@restoreBackup',
        'as' => 'cbt.question_banks.restore_backup',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.save_soal_ajax' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/save-soal-ajax',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@saveSoalAjax',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@saveSoalAjax',
        'as' => 'cbt.question_banks.save_soal_ajax',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.upload_image' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/upload-image',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@uploadImage',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@uploadImage',
        'as' => 'cbt.question_banks.upload_image',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.upload_remote_image' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/upload-remote-image',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@uploadRemoteImage',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@uploadRemoteImage',
        'as' => 'cbt.question_banks.upload_remote_image',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/question-banks/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@show',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@show',
        'as' => 'cbt.question_banks.show',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.detail' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/question-banks/{id}/detail',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@detailView',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@detailView',
        'as' => 'cbt.question_banks.detail',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.detail_json' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/question-banks/{id}/detail-json',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@getDetailJson',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@getDetailJson',
        'as' => 'cbt.question_banks.detail_json',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.get_detail' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/get-detail',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@getDetailPost',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@getDetailPost',
        'as' => 'cbt.question_banks.get_detail',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.check_sync' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/question-banks/api-check-sync/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@checkSyncStatus',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@checkSyncStatus',
        'as' => 'cbt.question_banks.check_sync',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.sync_kartu' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/api-sync-kartu',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@syncKartu',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@syncKartu',
        'as' => 'cbt.question_banks.sync_kartu',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.reorder_questions' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/reorder-questions',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@reorderQuestions',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@reorderQuestions',
        'as' => 'cbt.question_banks.reorder_questions',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.save_tampilkan' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/soal-tampil',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@saveTampilkan',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@saveTampilkan',
        'as' => 'cbt.question_banks.save_tampilkan',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.generate_ai' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/generate-ai',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@generateAi',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@generateAi',
        'as' => 'cbt.question_banks.generate_ai',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.save_ai_generated' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/save-ai-generated',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@saveAiGenerated',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@saveAiGenerated',
        'as' => 'cbt.question_banks.save_ai_generated',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.generate_similar_ai' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/generate-similar-ai',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@generateSimilarAi',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@generateSimilarAi',
        'as' => 'cbt.question_banks.generate_similar_ai',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.edit' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/question-banks/{id}/edit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@editView',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@editView',
        'as' => 'cbt.question_banks.edit',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.editor' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/question-banks/{id}/editor',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@editorView',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@editorView',
        'as' => 'cbt.question_banks.editor',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.buatsoal' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/question-banks/{id}/buatsoal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@editorView',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@editorView',
        'as' => 'cbt.question_banks.buatsoal',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.soal_by_number' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/question-banks/{id}/soal-by-number',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@getSoalByNumber',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@getSoalByNumber',
        'as' => 'cbt.question_banks.soal_by_number',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.export_backup' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/question-banks/{id}/export-backup',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@exportBackup',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@exportBackup',
        'as' => 'cbt.question_banks.export_backup',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'cbt/question-banks/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@update',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@update',
        'as' => 'cbt.question_banks.update',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/question-banks/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@destroy',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@destroy',
        'as' => 'cbt.question_banks.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.copy' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/{id}/copy',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@copyBank',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@copyBank',
        'as' => 'cbt.question_banks.copy',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.questions.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/questions',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@storeQuestion',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@storeQuestion',
        'as' => 'cbt.question_banks.questions.store',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.questions.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/question-banks/questions/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@deleteQuestion',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@deleteQuestion',
        'as' => 'cbt.question_banks.questions.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.check_duplicate' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/check-duplicate',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@checkDuplicate',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@checkDuplicate',
        'as' => 'cbt.question_banks.check_duplicate',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.validate_bloom' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/question-banks/{id}/validate-bloom',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@validateBloom',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@validateBloom',
        'as' => 'cbt.question_banks.validate_bloom',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.questions.import' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/question-banks/{bankId}/import',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'auth',
          4 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@importView',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@importView',
        'as' => 'cbt.question_banks.questions.import',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.generate_from_kartu_item' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/generate-from-kartu-item',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@generateFromKartuItem',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@generateFromKartuItem',
        'as' => 'cbt.question_banks.generate_from_kartu_item',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.paraphrase_question' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/paraphrase-question',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@paraphraseQuestion',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@paraphraseQuestion',
        'as' => 'cbt.question_banks.paraphrase_question',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.improve_distractors' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/improve-distractors',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@improveDistractors',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@improveDistractors',
        'as' => 'cbt.question_banks.improve_distractors',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.validate_question' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/validate-question',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@validateQuestion',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@validateQuestion',
        'as' => 'cbt.question_banks.validate_question',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.question_banks.questions.import_store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/question-banks/{bankId}/questions/import',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'auth',
          4 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@importQuestions',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@importQuestions',
        'as' => 'cbt.question_banks.questions.import_store',
        'namespace' => NULL,
        'prefix' => 'cbt/question-banks',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/quality',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@summary',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@summary',
        'as' => 'cbt.quality.index',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.summary' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/quality/summary',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@summary',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@summary',
        'as' => 'cbt.quality.summary',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.duplikasi' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/quality/duplikasi',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@duplikasi',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@duplikasi',
        'as' => 'cbt.quality.duplikasi',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.rehash_bank' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/quality/rehash-bank/{bankId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@rehashBank',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@rehashBank',
        'as' => 'cbt.quality.rehash_bank',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.item_analysis' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/quality/item-analysis/{scheduleId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@itemAnalysis',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@itemAnalysis',
        'as' => 'cbt.quality.item_analysis',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.dif_analysis' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/quality/dif-analysis/{scheduleId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@difAnalysis',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@difAnalysis',
        'as' => 'cbt.quality.dif_analysis',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.rasch_calibration' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/quality/rasch-calibration/{scheduleId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@raschCalibration',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@raschCalibration',
        'as' => 'cbt.quality.rasch_calibration',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.irt_calibration' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/quality/irt-calibration/{scheduleId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@irtCalibration',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@irtCalibration',
        'as' => 'cbt.quality.irt_calibration',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.calibrate_bank' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/quality/calibrate-bank/{scheduleId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@calibrateBank',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@calibrateBank',
        'as' => 'cbt.quality.calibrate_bank',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.export_item_analysis' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/quality/export-item-analysis/{scheduleId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@exportItemAnalysis',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@exportItemAnalysis',
        'as' => 'cbt.quality.export_item_analysis',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.national_report' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/quality/national-report',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@nationalReport',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@nationalReport',
        'as' => 'cbt.quality.national_report',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.generate_report' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/quality/generate-report',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@generateReport',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@generateReport',
        'as' => 'cbt.quality.generate_report',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.suggest_revision' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/quality/suggest-revision',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@suggestRevision',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@suggestRevision',
        'as' => 'cbt.quality.suggest_revision',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.rehash_missing' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/quality/rehash-missing',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@rehashMissing',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@rehashMissing',
        'as' => 'cbt.quality.rehash_missing',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.capaian.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/quality/capaian-pembelajaran',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@capaianPembelajaran',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@capaianPembelajaran',
        'as' => 'cbt.quality.capaian.index',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.capaian.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/quality/capaian-pembelajaran',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@simpanCapaian',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@simpanCapaian',
        'as' => 'cbt.quality.capaian.store',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.capaian.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/quality/capaian-pembelajaran/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@hapusCapaian',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@hapusCapaian',
        'as' => 'cbt.quality.capaian.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.quality.capaian.seed' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/quality/capaian-pembelajaran/seed',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QualityDashboardController@seedCapaian',
        'controller' => 'App\\Http\\Controllers\\QualityDashboardController@seedCapaian',
        'as' => 'cbt.quality.capaian.seed',
        'namespace' => NULL,
        'prefix' => 'cbt/quality',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.activation.siswa_ruang' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/activation/siswa',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ActivationController@siswaRuang',
        'controller' => 'App\\Http\\Controllers\\ActivationController@siswaRuang',
        'as' => 'cbt.activation.siswa_ruang',
        'namespace' => NULL,
        'prefix' => 'cbt/activation',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.activation.activate' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/activation/activate',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ActivationController@activate',
        'controller' => 'App\\Http\\Controllers\\ActivationController@activate',
        'as' => 'cbt.activation.activate',
        'namespace' => NULL,
        'prefix' => 'cbt/activation',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.activation.session' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/activation/session',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ActivationController@activateSession',
        'controller' => 'App\\Http\\Controllers\\ActivationController@activateSession',
        'as' => 'cbt.activation.session',
        'namespace' => NULL,
        'prefix' => 'cbt/activation',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/kartu-soal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@index',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@index',
        'as' => 'cbt.kartu_soal.index',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.create' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/kartu-soal/create',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@create',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@create',
        'as' => 'cbt.kartu_soal.create',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/kartu-soal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@store',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@store',
        'as' => 'cbt.kartu_soal.store',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/kartu-soal/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@show',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@show',
        'as' => 'cbt.kartu_soal.show',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.detail' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/kartu-soal/{id}/detail',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@show',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@show',
        'as' => 'cbt.kartu_soal.detail',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.edit' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/kartu-soal/{id}/edit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@edit',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@edit',
        'as' => 'cbt.kartu_soal.edit',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'cbt/kartu-soal/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@update',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@update',
        'as' => 'cbt.kartu_soal.update',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/kartu-soal/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@destroy',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@destroy',
        'as' => 'cbt.kartu_soal.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.items.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/kartu-soal/{id}/items',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@addItem',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@addItem',
        'as' => 'cbt.kartu_soal.items.store',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.items.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'cbt/kartu-soal/{id}/items/{itemId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@updateItem',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@updateItem',
        'as' => 'cbt.kartu_soal.items.update',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.items.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/kartu-soal/{id}/items/{itemId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@removeItem',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@removeItem',
        'as' => 'cbt.kartu_soal.items.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.items.bulk_delete' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/kartu-soal/{id}/items/bulk-delete',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@bulkRemoveItems',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@bulkRemoveItems',
        'as' => 'cbt.kartu_soal.items.bulk_delete',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.items.reorder' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/kartu-soal/{id}/items/reorder',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@reorder',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@reorder',
        'as' => 'cbt.kartu_soal.items.reorder',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.items.auto_reorder' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/kartu-soal/{id}/items/auto-reorder',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@autoReorder',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@autoReorder',
        'as' => 'cbt.kartu_soal.items.auto_reorder',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.items.clone' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/kartu-soal/{id}/items/{itemId}/clone',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@cloneItem',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@cloneItem',
        'as' => 'cbt.kartu_soal.items.clone',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.duplicate' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/kartu-soal/{id}/duplicate',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@duplicate',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@duplicate',
        'as' => 'cbt.kartu_soal.duplicate',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.submit' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/kartu-soal/{id}/submit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@submitForApproval',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@submitForApproval',
        'as' => 'cbt.kartu_soal.submit',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.approve' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/kartu-soal/{id}/approve',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@approve',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@approve',
        'as' => 'cbt.kartu_soal.approve',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.cancel_approval' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/kartu-soal/{id}/cancel-approval',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@cancelApproval',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@cancelApproval',
        'as' => 'cbt.kartu_soal.cancel_approval',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.return_revision' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/kartu-soal/{id}/return-for-revision',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@returnForRevision',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@returnForRevision',
        'as' => 'cbt.kartu_soal.return_revision',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.workflow_check' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/kartu-soal/{id}/workflow-check',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@workflowCheck',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@workflowCheck',
        'as' => 'cbt.kartu_soal.workflow_check',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.print_pdf' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/kartu-soal/{id}/print-pdf',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@printPdf',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@printPdf',
        'as' => 'cbt.kartu_soal.print_pdf',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.print_pdf_paket' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/kartu-soal/{id}/print-pdf-paket/{bank}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@printPdfPaket',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@printPdfPaket',
        'as' => 'cbt.kartu_soal.print_pdf_paket',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'bank' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.download_pdf' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/kartu-soal/{id}/download-pdf',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@downloadPdf',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@downloadPdf',
        'as' => 'cbt.kartu_soal.download_pdf',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.download_pdf_paket' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/kartu-soal/{id}/download-pdf-paket/{bank}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@downloadPdfPaket',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@downloadPdfPaket',
        'as' => 'cbt.kartu_soal.download_pdf_paket',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'bank' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.download_word' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/kartu-soal/{id}/download-word',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@downloadWord',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@downloadWord',
        'as' => 'cbt.kartu_soal.download_word',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.generate_bank' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/kartu-soal/{id}/generate-bank',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@generateBank',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@generateBank',
        'as' => 'cbt.kartu_soal.generate_bank',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.generate_items_from_tp' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/kartu-soal/{id}/generate-items-from-tp',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@generateItemsFromTp',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@generateItemsFromTp',
        'as' => 'cbt.kartu_soal.generate_items_from_tp',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.validate_coverage' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/kartu-soal/{id}/validate-coverage',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@validateCoverage',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@validateCoverage',
        'as' => 'cbt.kartu_soal.validate_coverage',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.suggest_improvement' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/kartu-soal/{id}/suggest-improvement',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@suggestImprovement',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@suggestImprovement',
        'as' => 'cbt.kartu_soal.suggest_improvement',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.bulk_delete' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/kartu-soal/bulk-delete',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@bulkDestroy',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@bulkDestroy',
        'as' => 'cbt.kartu_soal.bulk_delete',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.kartu_soal.delete' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/kartu-soal/delete',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@destroy',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@destroy',
        'as' => 'cbt.kartu_soal.delete',
        'namespace' => NULL,
        'prefix' => 'cbt/kartu-soal',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikController@index',
        'controller' => 'App\\Http\\Controllers\\PraktikController@index',
        'as' => 'cbt.praktik.index',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/praktik',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikController@store',
        'controller' => 'App\\Http\\Controllers\\PraktikController@store',
        'as' => 'cbt.praktik.store',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.references' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik/references',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikController@references',
        'controller' => 'App\\Http\\Controllers\\PraktikController@references',
        'as' => 'cbt.praktik.references',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.templates.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik/templates',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikTemplateController@index',
        'controller' => 'App\\Http\\Controllers\\PraktikTemplateController@index',
        'as' => 'cbt.praktik.templates.index',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik/templates',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.templates.create' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik/templates/create',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikTemplateController@create',
        'controller' => 'App\\Http\\Controllers\\PraktikTemplateController@create',
        'as' => 'cbt.praktik.templates.create',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik/templates',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.templates.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/praktik/templates',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikTemplateController@store',
        'controller' => 'App\\Http\\Controllers\\PraktikTemplateController@store',
        'as' => 'cbt.praktik.templates.store',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik/templates',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.templates.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik/templates/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikTemplateController@show',
        'controller' => 'App\\Http\\Controllers\\PraktikTemplateController@show',
        'as' => 'cbt.praktik.templates.show',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik/templates',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.templates.edit' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik/templates/{id}/edit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikTemplateController@edit',
        'controller' => 'App\\Http\\Controllers\\PraktikTemplateController@edit',
        'as' => 'cbt.praktik.templates.edit',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik/templates',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.templates.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'cbt/praktik/templates/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikTemplateController@update',
        'controller' => 'App\\Http\\Controllers\\PraktikTemplateController@update',
        'as' => 'cbt.praktik.templates.update',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik/templates',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.templates.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/praktik/templates/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikTemplateController@destroy',
        'controller' => 'App\\Http\\Controllers\\PraktikTemplateController@destroy',
        'as' => 'cbt.praktik.templates.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik/templates',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.templates.generate_ai' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/praktik/templates/generate-ai',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikTemplateController@generateAi',
        'controller' => 'App\\Http\\Controllers\\PraktikTemplateController@generateAi',
        'as' => 'cbt.praktik.templates.generate_ai',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik/templates',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikController@show',
        'controller' => 'App\\Http\\Controllers\\PraktikController@show',
        'as' => 'cbt.praktik.show',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'cbt/praktik/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikController@update',
        'controller' => 'App\\Http\\Controllers\\PraktikController@update',
        'as' => 'cbt.praktik.update',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/praktik/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikController@destroy',
        'controller' => 'App\\Http\\Controllers\\PraktikController@destroy',
        'as' => 'cbt.praktik.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.activate' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/praktik/{id}/activate',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikController@activate',
        'controller' => 'App\\Http\\Controllers\\PraktikController@activate',
        'as' => 'cbt.praktik.activate',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.monitor' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik/{id}/monitor',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikController@monitor',
        'controller' => 'App\\Http\\Controllers\\PraktikController@monitor',
        'as' => 'cbt.praktik.monitor',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.monitor_data' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik/{id}/monitor-data',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikController@getMonitorData',
        'controller' => 'App\\Http\\Controllers\\PraktikController@getMonitorData',
        'as' => 'cbt.praktik.monitor_data',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.rubriks.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik/{id}/rubriks',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikRubrikController@index',
        'controller' => 'App\\Http\\Controllers\\PraktikRubrikController@index',
        'as' => 'cbt.praktik.rubriks.index',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.rubriks.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/praktik/{id}/rubriks',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikRubrikController@store',
        'controller' => 'App\\Http\\Controllers\\PraktikRubrikController@store',
        'as' => 'cbt.praktik.rubriks.store',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.rubriks.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'cbt/praktik/rubriks/{rubrikId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikRubrikController@update',
        'controller' => 'App\\Http\\Controllers\\PraktikRubrikController@update',
        'as' => 'cbt.praktik.rubriks.update',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.rubriks.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/praktik/rubriks/{rubrikId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikRubrikController@destroy',
        'controller' => 'App\\Http\\Controllers\\PraktikRubrikController@destroy',
        'as' => 'cbt.praktik.rubriks.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.rubriks.levels.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/praktik/rubriks/{rubrikId}/levels',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikRubrikController@storeLevel',
        'controller' => 'App\\Http\\Controllers\\PraktikRubrikController@storeLevel',
        'as' => 'cbt.praktik.rubriks.levels.store',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.rubriks.levels.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'cbt/praktik/levels/{levelId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikRubrikController@updateLevel',
        'controller' => 'App\\Http\\Controllers\\PraktikRubrikController@updateLevel',
        'as' => 'cbt.praktik.rubriks.levels.update',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.rubriks.levels.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/praktik/levels/{levelId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikRubrikController@destroyLevel',
        'controller' => 'App\\Http\\Controllers\\PraktikRubrikController@destroyLevel',
        'as' => 'cbt.praktik.rubriks.levels.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.hasil.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik/{id}/hasil',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikHasilController@hasilIndex',
        'controller' => 'App\\Http\\Controllers\\PraktikHasilController@hasilIndex',
        'as' => 'cbt.praktik.hasil.index',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.hasil.export' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik/{id}/hasil/export',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikHasilController@eksporCsv',
        'controller' => 'App\\Http\\Controllers\\PraktikHasilController@eksporCsv',
        'as' => 'cbt.praktik.hasil.export',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.hasil.cetak' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik/{id}/hasil/cetak',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikHasilController@cetak',
        'controller' => 'App\\Http\\Controllers\\PraktikHasilController@cetak',
        'as' => 'cbt.praktik.hasil.cetak',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.hasil.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik/hasil/{hasilId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikHasilController@showHasil',
        'controller' => 'App\\Http\\Controllers\\PraktikHasilController@showHasil',
        'as' => 'cbt.praktik.hasil.show',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.hasil.nilai' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/praktik/hasil/{hasilId}/nilai',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikHasilController@nilai',
        'controller' => 'App\\Http\\Controllers\\PraktikHasilController@nilai',
        'as' => 'cbt.praktik.hasil.nilai',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.hasil.assessor' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/praktik/hasil/{hasilId}/assessor',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikHasilController@assessor',
        'controller' => 'App\\Http\\Controllers\\PraktikHasilController@assessor',
        'as' => 'cbt.praktik.hasil.assessor',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.audit.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik/{id}/audit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikAuditController@index',
        'controller' => 'App\\Http\\Controllers\\PraktikAuditController@index',
        'as' => 'cbt.praktik.audit.index',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.audit.anomali' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik/{id}/audit/anomali',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikAuditController@anomali',
        'controller' => 'App\\Http\\Controllers\\PraktikAuditController@anomali',
        'as' => 'cbt.praktik.audit.anomali',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.praktik.audit.hasil' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/praktik/hasil/{hasilId}/audit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\PraktikAuditController@hasilAudit',
        'controller' => 'App\\Http\\Controllers\\PraktikAuditController@hasilAudit',
        'as' => 'cbt.praktik.audit.hasil',
        'namespace' => NULL,
        'prefix' => 'cbt/praktik',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'hasilId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.schedules.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/schedules',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamScheduleController@index',
        'controller' => 'App\\Http\\Controllers\\ExamScheduleController@index',
        'as' => 'cbt.schedules.index',
        'namespace' => NULL,
        'prefix' => 'cbt/schedules',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.schedules.show' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/schedules/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamScheduleController@show',
        'controller' => 'App\\Http\\Controllers\\ExamScheduleController@show',
        'as' => 'cbt.schedules.show',
        'namespace' => NULL,
        'prefix' => 'cbt/schedules',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.schedules.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/schedules',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamScheduleController@store',
        'controller' => 'App\\Http\\Controllers\\ExamScheduleController@store',
        'as' => 'cbt.schedules.store',
        'namespace' => NULL,
        'prefix' => 'cbt/schedules',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.schedules.bulk_delete' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/schedules/bulk-delete',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamScheduleController@bulkDestroy',
        'controller' => 'App\\Http\\Controllers\\ExamScheduleController@bulkDestroy',
        'as' => 'cbt.schedules.bulk_delete',
        'namespace' => NULL,
        'prefix' => 'cbt/schedules',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.schedules.aktifkan_jadwal' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/schedules/aktifkan-jadwal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamScheduleController@aktifkanJadwal',
        'controller' => 'App\\Http\\Controllers\\ExamScheduleController@aktifkanJadwal',
        'as' => 'cbt.schedules.aktifkan_jadwal',
        'namespace' => NULL,
        'prefix' => 'cbt/schedules',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.schedules.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'cbt/schedules/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamScheduleController@update',
        'controller' => 'App\\Http\\Controllers\\ExamScheduleController@update',
        'as' => 'cbt.schedules.update',
        'namespace' => NULL,
        'prefix' => 'cbt/schedules',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.schedules.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/schedules/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamScheduleController@destroy',
        'controller' => 'App\\Http\\Controllers\\ExamScheduleController@destroy',
        'as' => 'cbt.schedules.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/schedules',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.schedules.toggle_status' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/schedules/{id}/toggle-status',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamScheduleController@toggleStatus',
        'controller' => 'App\\Http\\Controllers\\ExamScheduleController@toggleStatus',
        'as' => 'cbt.schedules.toggle_status',
        'namespace' => NULL,
        'prefix' => 'cbt/schedules',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.schedules.generate_token' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/schedules/{id}/generate-token',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamScheduleController@generateToken',
        'controller' => 'App\\Http\\Controllers\\ExamScheduleController@generateToken',
        'as' => 'cbt.schedules.generate_token',
        'namespace' => NULL,
        'prefix' => 'cbt/schedules',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/learning-objectives',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@index',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@index',
        'as' => 'cbt.guru.tujuan.index',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.template' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/learning-objectives/template',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@template',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@template',
        'as' => 'cbt.guru.tujuan.template',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.export' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/learning-objectives/export',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@ekspor',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@ekspor',
        'as' => 'cbt.guru.tujuan.export',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.export_pdf' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/learning-objectives/export-pdf',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@exportPdf',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@exportPdf',
        'as' => 'cbt.guru.tujuan.export_pdf',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.alut_export' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/learning-objectives/alut-export',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@alutExport',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@alutExport',
        'as' => 'cbt.guru.tujuan.alut_export',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.next_kode' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/learning-objectives/next-kode',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@nextKode',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@nextKode',
        'as' => 'cbt.guru.tujuan.next_kode',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.cp_opsi' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/learning-objectives/cp-opsi',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@cpOpsi',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@cpOpsi',
        'as' => 'cbt.guru.tujuan.cp_opsi',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.import' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/learning-objectives/import',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:6,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@imporBerkas',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@imporBerkas',
        'as' => 'cbt.guru.tujuan.import',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.batch' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/learning-objectives/batch',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:10,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@batchStore',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@batchStore',
        'as' => 'cbt.guru.tujuan.batch',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.bulk_destroy' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/learning-objectives/bulk-delete',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:20,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@bulkDestroy',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@bulkDestroy',
        'as' => 'cbt.guru.tujuan.bulk_destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.bulk_toggle' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/learning-objectives/bulk-toggle',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:20,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@bulkToggleStatus',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@bulkToggleStatus',
        'as' => 'cbt.guru.tujuan.bulk_toggle',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.copy_from' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/learning-objectives/copy-from',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:10,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@salinSemester',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@salinSemester',
        'as' => 'cbt.guru.tujuan.copy_from',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.kktp' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/learning-objectives/kktp',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:10,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@generateKktp',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@generateKktp',
        'as' => 'cbt.guru.tujuan.kktp',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.generate_tp' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/learning-objectives/generate-tp',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:10,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@generateTpFromCp',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@generateTpFromCp',
        'as' => 'cbt.guru.tujuan.generate_tp',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.regenerate_tp' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/learning-objectives/regenerate-tp',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:10,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@regenerateTp',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@regenerateTp',
        'as' => 'cbt.guru.tujuan.regenerate_tp',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.alut' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/learning-objectives/alut',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:10,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@generateAlut',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@generateAlut',
        'as' => 'cbt.guru.tujuan.alut',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.alut_apply' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/learning-objectives/alut-apply',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:20,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@applyAlut',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@applyAlut',
        'as' => 'cbt.guru.tujuan.alut_apply',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.store' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/learning-objectives',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:30,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@store',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@store',
        'as' => 'cbt.guru.tujuan.store',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.update' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'cbt/learning-objectives/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:30,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@update',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@update',
        'as' => 'cbt.guru.tujuan.update',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.destroy' => 
    array (
      'methods' => 
      array (
        0 => 'DELETE',
      ),
      'uri' => 'cbt/learning-objectives/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:30,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@destroy',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@destroy',
        'as' => 'cbt.guru.tujuan.destroy',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.duplicate' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/learning-objectives/{id}/duplicate',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:20,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@duplicate',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@duplicate',
        'as' => 'cbt.guru.tujuan.duplicate',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.toggle' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/learning-objectives/{id}/toggle',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:30,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@toggleStatus',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@toggleStatus',
        'as' => 'cbt.guru.tujuan.toggle',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.approve' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/learning-objectives/{id}/approve',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:30,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@approve',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@approve',
        'as' => 'cbt.guru.tujuan.approve',
        'namespace' => NULL,
        'prefix' => 'cbt/learning-objectives',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'id' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.legacy.' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/guru/tujuan',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@index',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@index',
        'as' => 'cbt.guru.tujuan.legacy.',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/tujuan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.legacy.generated::Qw7003VEfMwjXOA3' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/guru/tujuan/template',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@template',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@template',
        'as' => 'cbt.guru.tujuan.legacy.generated::Qw7003VEfMwjXOA3',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/tujuan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.legacy.generated::Ioe5FKfBtPppt7eD' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/guru/tujuan/download_template',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@template',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@template',
        'as' => 'cbt.guru.tujuan.legacy.generated::Ioe5FKfBtPppt7eD',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/tujuan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.legacy.generated::KCKOUSogTAcWDWZU' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/guru/tujuan/export',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@exportPdf',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@exportPdf',
        'as' => 'cbt.guru.tujuan.legacy.generated::KCKOUSogTAcWDWZU',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/tujuan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.legacy.generated::r242EtLAqcr28OdY' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/guru/tujuan/export_excel',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@ekspor',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@ekspor',
        'as' => 'cbt.guru.tujuan.legacy.generated::r242EtLAqcr28OdY',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/tujuan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.legacy.generated::iLkg9Yj8EWsYVaSG' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/guru/tujuan/get_next_kode',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@nextKode',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@nextKode',
        'as' => 'cbt.guru.tujuan.legacy.generated::iLkg9Yj8EWsYVaSG',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/tujuan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.legacy.generated::pANtPhHzMhV7rMk3' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/guru/tujuan/cp_opsi',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@cpOpsi',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@cpOpsi',
        'as' => 'cbt.guru.tujuan.legacy.generated::pANtPhHzMhV7rMk3',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/tujuan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.legacy.generated::vxMMqkZEUU84V4Cd' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/guru/tujuan/create',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@store',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@store',
        'as' => 'cbt.guru.tujuan.legacy.generated::vxMMqkZEUU84V4Cd',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/tujuan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.legacy.generated::epwa6CiBt4uCCyZH' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/guru/tujuan/delete',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@destroy',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@destroy',
        'as' => 'cbt.guru.tujuan.legacy.generated::epwa6CiBt4uCCyZH',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/tujuan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.legacy.generated::180JA7jetmCXNUlp' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/guru/tujuan/toggleStatus',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@toggleStatus',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@toggleStatus',
        'as' => 'cbt.guru.tujuan.legacy.generated::180JA7jetmCXNUlp',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/tujuan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.legacy.generated::FM4ZCKeYYLrf15dS' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/guru/tujuan/bulkToggleStatus',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@bulkToggleStatus',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@bulkToggleStatus',
        'as' => 'cbt.guru.tujuan.legacy.generated::FM4ZCKeYYLrf15dS',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/tujuan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.legacy.generated::x1V6Pnh3Zfnyh9ZE' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/guru/tujuan/duplicate',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@duplicate',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@duplicate',
        'as' => 'cbt.guru.tujuan.legacy.generated::x1V6Pnh3Zfnyh9ZE',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/tujuan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.legacy.generated::M5UNZfvJ9DaNsqvI' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/guru/tujuan/copy_from',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@salinSemester',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@salinSemester',
        'as' => 'cbt.guru.tujuan.legacy.generated::M5UNZfvJ9DaNsqvI',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/tujuan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.tujuan.legacy.generated::iIk1qYwQEouUnjkt' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/guru/tujuan/import_excel',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\TujuanController@imporBerkas',
        'controller' => 'App\\Http\\Controllers\\Guru\\TujuanController@imporBerkas',
        'as' => 'cbt.guru.tujuan.legacy.generated::iIk1qYwQEouUnjkt',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/tujuan',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.nilai.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/guru/nilai',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\NilaiController@index',
        'controller' => 'App\\Http\\Controllers\\Guru\\NilaiController@index',
        'as' => 'cbt.guru.nilai.index',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/nilai',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.nilai.proses' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/guru/nilai/proses',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\NilaiController@inputProses',
        'controller' => 'App\\Http\\Controllers\\Guru\\NilaiController@inputProses',
        'as' => 'cbt.guru.nilai.proses',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/nilai',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.nilai.save_proses' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/guru/nilai/saveProses',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:30,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\NilaiController@saveProses',
        'controller' => 'App\\Http\\Controllers\\Guru\\NilaiController@saveProses',
        'as' => 'cbt.guru.nilai.save_proses',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/nilai',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.nilai.sts' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/guru/nilai/sts',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\NilaiController@inputSts',
        'controller' => 'App\\Http\\Controllers\\Guru\\NilaiController@inputSts',
        'as' => 'cbt.guru.nilai.sts',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/nilai',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.nilai.save_sts' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/guru/nilai/saveSts',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:30,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\NilaiController@saveSts',
        'controller' => 'App\\Http\\Controllers\\Guru\\NilaiController@saveSts',
        'as' => 'cbt.guru.nilai.save_sts',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/nilai',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.nilai.akhir' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/guru/nilai/akhir',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\NilaiController@inputAkhir',
        'controller' => 'App\\Http\\Controllers\\Guru\\NilaiController@inputAkhir',
        'as' => 'cbt.guru.nilai.akhir',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/nilai',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.nilai.save_akhir' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/guru/nilai/saveAkhir',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:30,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\NilaiController@saveAkhir',
        'controller' => 'App\\Http\\Controllers\\Guru\\NilaiController@saveAkhir',
        'as' => 'cbt.guru.nilai.save_akhir',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/nilai',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.nilai.jadwal_cbt' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/guru/nilai/jadwal-cbt',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\NilaiController@jadwalCbt',
        'controller' => 'App\\Http\\Controllers\\Guru\\NilaiController@jadwalCbt',
        'as' => 'cbt.guru.nilai.jadwal_cbt',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/nilai',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.nilai.impor_cbt' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/guru/nilai/impor-cbt',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
          3 => 'throttle:10,1',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\NilaiController@imporCbt',
        'controller' => 'App\\Http\\Controllers\\Guru\\NilaiController@imporCbt',
        'as' => 'cbt.guru.nilai.impor_cbt',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/nilai',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.nilai.rekap' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/guru/nilai/rekap',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\NilaiController@rekap',
        'controller' => 'App\\Http\\Controllers\\Guru\\NilaiController@rekap',
        'as' => 'cbt.guru.nilai.rekap',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/nilai',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.guru.nilai.rekap_csv' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/guru/nilai/rekap/csv',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Guru\\NilaiController@rekapCsv',
        'controller' => 'App\\Http\\Controllers\\Guru\\NilaiController@rekapCsv',
        'as' => 'cbt.guru.nilai.rekap_csv',
        'namespace' => NULL,
        'prefix' => 'cbt/guru/nilai',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.grades.rekap_export' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/grades/rekap/export',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamGradeController@exportRekap',
        'controller' => 'App\\Http\\Controllers\\ExamGradeController@exportRekap',
        'as' => 'cbt.grades.rekap_export',
        'namespace' => NULL,
        'prefix' => 'cbt/grades',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.grades.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/grades/{scheduleId}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamGradeController@index',
        'controller' => 'App\\Http\\Controllers\\ExamGradeController@index',
        'as' => 'cbt.grades.index',
        'namespace' => NULL,
        'prefix' => 'cbt/grades',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'scheduleId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.grades.student_answers' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/grades/attempts/{attemptId}/answers',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamGradeController@showStudentAnswers',
        'controller' => 'App\\Http\\Controllers\\ExamGradeController@showStudentAnswers',
        'as' => 'cbt.grades.student_answers',
        'namespace' => NULL,
        'prefix' => 'cbt/grades',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'attemptId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.grades.koreksi_esai' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/grades/answers/{answerId}/koreksi-esai',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamGradeController@koreksiEsai',
        'controller' => 'App\\Http\\Controllers\\ExamGradeController@koreksiEsai',
        'as' => 'cbt.grades.koreksi_esai',
        'namespace' => NULL,
        'prefix' => 'cbt/grades',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'answerId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.grades.koreksi_jawaban' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/grades/answers/{answerId}/koreksi-jawaban',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamGradeController@koreksiJawaban',
        'controller' => 'App\\Http\\Controllers\\ExamGradeController@koreksiJawaban',
        'as' => 'cbt.grades.koreksi_jawaban',
        'namespace' => NULL,
        'prefix' => 'cbt/grades',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'answerId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.grades.recalculate' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/grades/{scheduleId}/recalculate',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamGradeController@recalculateSchedule',
        'controller' => 'App\\Http\\Controllers\\ExamGradeController@recalculateSchedule',
        'as' => 'cbt.grades.recalculate',
        'namespace' => NULL,
        'prefix' => 'cbt/grades',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'scheduleId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.grades.export_csv' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/grades/{scheduleId}/export-csv',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamGradeController@exportCsv',
        'controller' => 'App\\Http\\Controllers\\ExamGradeController@exportCsv',
        'as' => 'cbt.grades.export_csv',
        'namespace' => NULL,
        'prefix' => 'cbt/grades',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'scheduleId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.grades.ai_grade' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/grades/answers/{answerId}/ai-grade',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\AiGradingController@grade',
        'controller' => 'App\\Http\\Controllers\\AiGradingController@grade',
        'as' => 'cbt.grades.ai_grade',
        'namespace' => NULL,
        'prefix' => 'cbt/grades',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.grades.ai_accept' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/grades/answers/{answerId}/ai-accept',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\AiGradingController@accept',
        'controller' => 'App\\Http\\Controllers\\AiGradingController@accept',
        'as' => 'cbt.grades.ai_accept',
        'namespace' => NULL,
        'prefix' => 'cbt/grades',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.grades.ai_history' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/grades/answers/{answerId}/ai-history',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\AiGradingController@history',
        'controller' => 'App\\Http\\Controllers\\AiGradingController@history',
        'as' => 'cbt.grades.ai_history',
        'namespace' => NULL,
        'prefix' => 'cbt/grades',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.grades.batch_score' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/grades/{scheduleId}/batch-score',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamGradeController@batchScore',
        'controller' => 'App\\Http\\Controllers\\ExamGradeController@batchScore',
        'as' => 'cbt.grades.batch_score',
        'namespace' => NULL,
        'prefix' => 'cbt/grades',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'scheduleId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.grades.batch_violations' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/grades/{scheduleId}/batch-violations',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamGradeController@batchViolations',
        'controller' => 'App\\Http\\Controllers\\ExamGradeController@batchViolations',
        'as' => 'cbt.grades.batch_violations',
        'namespace' => NULL,
        'prefix' => 'cbt/grades',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'scheduleId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.grades.batch_mark' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/grades/{scheduleId}/batch-mark',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamGradeController@batchMark',
        'controller' => 'App\\Http\\Controllers\\ExamGradeController@batchMark',
        'as' => 'cbt.grades.batch_mark',
        'namespace' => NULL,
        'prefix' => 'cbt/grades',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'scheduleId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.grades.katrol' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/grades/{scheduleId}/katrol',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamGradeController@katrol',
        'controller' => 'App\\Http\\Controllers\\ExamGradeController@katrol',
        'as' => 'cbt.grades.katrol',
        'namespace' => NULL,
        'prefix' => 'cbt/grades',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'scheduleId' => '[0-9]+',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/validasi',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@start',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@start',
        'as' => 'cbt.',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.generated::VNb2QhTeqECYZwbR' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/save_jawaban',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@saveAnswer',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@saveAnswer',
        'as' => 'cbt.generated::VNb2QhTeqECYZwbR',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.generated::cr2e4vr7LUoarxSB' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/toggle_ragu',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@toggleRagu',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@toggleRagu',
        'as' => 'cbt.generated::cr2e4vr7LUoarxSB',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.generated::HFDUVZEJZEZA1PT4' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/selesai_ujian',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.single_session',
          3 => 'cbt.role:siswa',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:288:"function (\\Illuminate\\Http\\Request $request, \\App\\Http\\Controllers\\StudentExamController $controller, \\App\\Actions\\Exam\\SelesaiUjianAction $action) {
            return $controller->finish($request, (int) $request->input(\'id_cbt_siswa\', $request->input(\'attempt_id\')), $action);
        }";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011180000000000000000";}}',
        'as' => 'cbt.generated::HFDUVZEJZEZA1PT4',
        'namespace' => NULL,
        'prefix' => '/cbt',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.index' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\Document\\DocumentController@index',
        'controller' => 'App\\Http\\Controllers\\Document\\DocumentController@index',
        'as' => 'cbt.documents.index',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.import' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/documents/import',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\Document\\DocumentController@import',
        'controller' => 'App\\Http\\Controllers\\Document\\DocumentController@import',
        'as' => 'cbt.documents.import',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.export' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/documents/export',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\Document\\DocumentController@export',
        'controller' => 'App\\Http\\Controllers\\Document\\DocumentController@export',
        'as' => 'cbt.documents.export',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.download' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/export/{export}/download',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\Document\\DocumentController@download',
        'controller' => 'App\\Http\\Controllers\\Document\\DocumentController@download',
        'as' => 'cbt.documents.download',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.import_detail' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/import/{import}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\Document\\DocumentController@showImport',
        'controller' => 'App\\Http\\Controllers\\Document\\DocumentController@showImport',
        'as' => 'cbt.documents.import_detail',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.templates.download' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/templates/download/{template}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\Document\\DocumentController@downloadTemplate',
        'controller' => 'App\\Http\\Controllers\\Document\\DocumentController@downloadTemplate',
        'as' => 'cbt.documents.templates.download',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.templates.upload' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/documents/templates/upload',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\Document\\DocumentController@uploadTemplate',
        'controller' => 'App\\Http\\Controllers\\Document\\DocumentController@uploadTemplate',
        'as' => 'cbt.documents.templates.upload',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.templates.generate' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/documents/templates/generate',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\Document\\DocumentController@generateFromTemplate',
        'controller' => 'App\\Http\\Controllers\\Document\\DocumentController@generateFromTemplate',
        'as' => 'cbt.documents.templates.generate',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.documents.templates.import' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/documents/templates/import/{module}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\Document\\DocumentController@downloadImportTemplate',
        'controller' => 'App\\Http\\Controllers\\Document\\DocumentController@downloadImportTemplate',
        'as' => 'cbt.documents.templates.import',
        'namespace' => NULL,
        'prefix' => 'cbt/documents',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::E7kn6sESkMlbZrnD' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'pengumuman',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:51:"fn () => \\redirect()->route(\'cbt.pengumuman.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"0000000000000f210000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::E7kn6sESkMlbZrnD',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::xE8wSLLBRPJ7DJO8' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtpengumuman',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:51:"fn () => \\redirect()->route(\'cbt.pengumuman.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011230000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::xE8wSLLBRPJ7DJO8',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::XGoXavWvprWzSHcp' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'guru/tujuan',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:52:"fn () => \\redirect()->route(\'cbt.guru.tujuan.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011250000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::XGoXavWvprWzSHcp',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::RmyZjqAEB8LnqjKy' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'guru/tujuan/export',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:57:"fn () => \\redirect()->route(\'cbt.guru.tujuan.export_pdf\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011270000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::RmyZjqAEB8LnqjKy',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::TEcaZYq0suwK7Ukg' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'guru/tujuan/export_excel',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:53:"fn () => \\redirect()->route(\'cbt.guru.tujuan.export\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011290000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::TEcaZYq0suwK7Ukg',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::NKKVP1y35EZMzLUL' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'guru/tujuan/download_template',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:55:"fn () => \\redirect()->route(\'cbt.guru.tujuan.template\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000112b0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::NKKVP1y35EZMzLUL',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.admin.dashboard' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'dashboard',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:380:"function (\\App\\Http\\Controllers\\AdminCbtController $controller) {
        $user = \\Illuminate\\Support\\Facades\\Auth::user();
        if ($user?->hasRole(\'siswa\')) {
            return \\redirect()->route(\'cbt.siswa.dashboard\');
        }
        \\abort_unless($user?->hasRole([\'admin\', \'guru\', \'panitia\', \'pengawas\']), 403);

        return $controller->dashboard(\\request());
    }";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000112d0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'cbt.admin.dashboard',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'kpi' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'kpi',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:50:"fn () => \\redirect()->route(\'cbt.quality.summary\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000112f0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'kpi',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::x7WLTHSaUMKNzO6D' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'dashboard/kpi',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:50:"fn () => \\redirect()->route(\'cbt.quality.summary\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011310000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::x7WLTHSaUMKNzO6D',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::sN5As1rsGwcIdz1Y' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/kpi',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:50:"fn () => \\redirect()->route(\'cbt.quality.summary\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011330000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::sN5As1rsGwcIdz1Y',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::Oz65OHx5fK2FKVA7' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:50:"fn () => \\redirect()->route(\'cbt.siswa.dashboard\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011350000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::Oz65OHx5fK2FKVA7',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::mieC2GVHbzrCFlJf' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtsiswa',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:50:"fn () => \\redirect()->route(\'cbt.siswa.dashboard\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011370000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::mieC2GVHbzrCFlJf',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::ZSuXSKzy3T1uHqRm' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtsiswa/cbt',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:50:"fn () => \\redirect()->route(\'cbt.siswa.dashboard\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011390000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::ZSuXSKzy3T1uHqRm',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::wxdUG1IlIfTbvwz9' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'siswa/profil',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:51:"fn () => \\redirect()->route(\'cbt.akun_siswa.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000113b0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::wxdUG1IlIfTbvwz9',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::L1VqChF0phNPEcYA' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/siswa/profil',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:51:"fn () => \\redirect()->route(\'cbt.akun_siswa.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000113d0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::L1VqChF0phNPEcYA',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::OkSItfLqqgwh2KRK' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtbanksoal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:50:"fn () => \\redirect()->route(\'cbt.admin.bank_soal\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000113f0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::OkSItfLqqgwh2KRK',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::bLpzZuayTZUuHe4g' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtbanksoal/addBank',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:56:"fn () => \\redirect()->route(\'cbt.question_banks.create\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011410000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::bLpzZuayTZUuHe4g',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::IGh41JaZalU9DeAT' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtbanksoal/editBank/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:72:"fn ($id) => \\redirect()->route(\'cbt.question_banks.edit\', [\'id\' => $id])";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011430000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::IGh41JaZalU9DeAT',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::2rfGYQTrqM4qwiNw' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtbanksoal/detail/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:74:"fn ($id) => \\redirect()->route(\'cbt.question_banks.detail\', [\'id\' => $id])";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011450000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::2rfGYQTrqM4qwiNw',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::4CsYQenSYeXf2RXY' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbtbanksoal/get_detail',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@getDetailPost',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@getDetailPost',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::4CsYQenSYeXf2RXY',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::rN9zO3vntEEo3ufs' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbtbanksoal/generate_ai',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@generateAi',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@generateAi',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::rN9zO3vntEEo3ufs',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::QXnqmZIhLf2UBWaZ' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbtbanksoal/save_ai_generated',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@saveAiGenerated',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@saveAiGenerated',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::QXnqmZIhLf2UBWaZ',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::MByl37C5ELkDcwQ4' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbtbanksoal/generate_similar_ai',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@generateSimilarAi',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@generateSimilarAi',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::MByl37C5ELkDcwQ4',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::MQ7B0xPEI45u4pYK' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtbanksoal/api-check-sync/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@checkSyncStatus',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@checkSyncStatus',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::MQ7B0xPEI45u4pYK',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::E5Cn5P6CgDvb4tYS' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbtbanksoal/api-sync-kartu',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\QuestionBankController@syncKartu',
        'controller' => 'App\\Http\\Controllers\\QuestionBankController@syncKartu',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::E5Cn5P6CgDvb4tYS',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::zjbRQl2SVBN7aUXd' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtbanksoal/buatsoal/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:74:"fn ($id) => \\redirect()->route(\'cbt.question_banks.editor\', [\'id\' => $id])";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011470000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::zjbRQl2SVBN7aUXd',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::mmbPn2vIJys3dysF' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtbanksoal/import/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:88:"fn ($id) => \\redirect()->route(\'cbt.question_banks.questions.import\', [\'bankId\' => $id])";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000114f0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::mmbPn2vIJys3dysF',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::8VVUSZRQdZFCrHtb' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtbanksoal/cleanup_images',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:57:"fn () => \\redirect()->route(\'cbt.question_banks.cleanup\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011510000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::8VVUSZRQdZFCrHtb',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::h8tjIFz1hNG4HiDw' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtjadwal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:268:"function (\\Illuminate\\Http\\Request $request, \\App\\Http\\Controllers\\AdminCbtController $controller) {
        if ($request->query->count() === 0) {
            return \\redirect()->route(\'cbt.admin.jadwal\');
        }

        return $controller->jadwal($request);
    }";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011530000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::h8tjIFz1hNG4HiDw',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::AtaC03r3nAbSUIkV' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtjadwal/add/{id?}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:182:"function ($id = null) {
        return $id
            ? \\redirect()->route(\'cbt.admin.jadwal.edit\', [\'id\' => $id])
            : \\redirect()->route(\'cbt.admin.jadwal.create\');
    }";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011550000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::AtaC03r3nAbSUIkV',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbtjadwal.aktifkan' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbtjadwal/aktifkan_jadwal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamScheduleController@aktifkanJadwal',
        'controller' => 'App\\Http\\Controllers\\ExamScheduleController@aktifkanJadwal',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'cbtjadwal.aktifkan',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbtjadwal.delete' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
        1 => 'DELETE',
      ),
      'uri' => 'cbtjadwal/deleteJadwal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamScheduleController@destroy',
        'controller' => 'App\\Http\\Controllers\\ExamScheduleController@destroy',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'cbtjadwal.delete',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbtjadwal.delete_all' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbtjadwal/deleteAllJadwal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\ExamScheduleController@bulkDestroy',
        'controller' => 'App\\Http\\Controllers\\ExamScheduleController@bulkDestroy',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'cbtjadwal.delete_all',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::Cp7XiSCOREEXRvkG' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtpengawas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:55:"fn () => \\redirect()->route(\'cbt.admin.pengawas.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011570000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::Cp7XiSCOREEXRvkG',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::4zL82SObReCN9Seb' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtnilai',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:46:"fn () => \\redirect()->route(\'cbt.admin.nilai\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000115c0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::4zL82SObReCN9Seb',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::lp468RazDjJHWcSu' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtcetak',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:46:"fn () => \\redirect()->route(\'cbt.admin.cetak\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000115e0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::lp468RazDjJHWcSu',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::LYbUZQAL3pijqJyI' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtstatus',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:47:"fn () => \\redirect()->route(\'cbt.status.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011600000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::LYbUZQAL3pijqJyI',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::01QIuY2Y2trnsaRy' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtstatus/gettgljadwalujian',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'auth',
          3 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@getTglJadwalUjian',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@getTglJadwalUjian',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::01QIuY2Y2trnsaRy',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::Udbmk0ryS5I2F7H2' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtstatus/getstatussiswa',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'auth',
          3 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@getStatusSiswa',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@getStatusSiswa',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::Udbmk0ryS5I2F7H2',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::zjHw15AVvv3pCr7c' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbtstatus/resettimer',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'auth',
          3 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@resetTimer',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@resetTimer',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::zjHw15AVvv3pCr7c',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::b3O4AyGWDtLMsxdb' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbtstatus/applyaction',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'auth',
          3 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@applyAction',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@applyAction',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::b3O4AyGWDtLMsxdb',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::7RxOncVT33eSJumo' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtstatus/live_stats',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'auth',
          3 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@getLiveStats',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@getLiveStats',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::7RxOncVT33eSJumo',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::kO9FbBCIYjcSVNre' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbtstatus/resetlogin',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'auth',
          3 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@resetLogin',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@resetLogin',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::kO9FbBCIYjcSVNre',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::fwJyeJboiQDyH7m0' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbtstatus/resetwaktu',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'auth',
          3 => 'cbt.role:admin,guru,panitia,pengawas',
        ),
        'uses' => 'App\\Http\\Controllers\\CbtStatusController@resetWaktu',
        'controller' => 'App\\Http\\Controllers\\CbtStatusController@resetWaktu',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::fwJyeJboiQDyH7m0',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::4vamDU98KHW8FQm6' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtkartusoal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:51:"fn () => \\redirect()->route(\'cbt.kartu_soal.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011620000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::4vamDU98KHW8FQm6',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::wXIlvaZQBYLqQkME' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtkartusoal/create',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:52:"fn () => \\redirect()->route(\'cbt.kartu_soal.create\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000116b0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::wXIlvaZQBYLqQkME',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::DfrTW7GdHuVH19xs' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtkartusoal/edit/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:68:"fn ($id) => \\redirect()->route(\'cbt.kartu_soal.edit\', [\'id\' => $id])";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000116d0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::DfrTW7GdHuVH19xs',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::qiZ2mTo7DNCW1O64' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtkartusoal/detail/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:86:"fn ($id) => \\redirect()->route(\'cbt.kartu_soal.show\', [\'id\' => $id, \'view\' => \'html\'])";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000116f0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::qiZ2mTo7DNCW1O64',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::xzfRwaC9gAddBlfG' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtkartusoal/printPdf/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:73:"fn ($id) => \\redirect()->route(\'cbt.kartu_soal.print_pdf\', [\'id\' => $id])";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011710000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::xzfRwaC9gAddBlfG',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::jNttsVRyjPe7UcHF' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtkartusoal/printPdfPaket/{id}/{bank}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:103:"fn ($id, $bank) => \\redirect()->route(\'cbt.kartu_soal.print_pdf_paket\', [\'id\' => $id, \'bank\' => $bank])";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011730000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::jNttsVRyjPe7UcHF',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbtkartusoal.delete' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbtkartusoal/delete',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@destroy',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@destroy',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'cbtkartusoal.delete',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbtkartusoal.bulk_delete' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbtkartusoal/bulk-delete',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@bulkDestroy',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@bulkDestroy',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'cbtkartusoal.bulk_delete',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbtkartusoal.generate_bank_from_kartu' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbtkartusoal/generateBankFromKartu',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@generateBankFromKartu',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@generateBankFromKartu',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'cbtkartusoal.generate_bank_from_kartu',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::JDFxJvgr0iNhs8cH' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbtkartusoal/generate_bank/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\KartusoalController@generateBank',
        'controller' => 'App\\Http\\Controllers\\KartusoalController@generateBank',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::JDFxJvgr0iNhs8cH',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::BqI4OpMN8JAELPiG' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt-quality/item-analysis/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => '\\App\\Http\\Controllers\\QualityDashboardController@itemAnalysis',
        'controller' => '\\App\\Http\\Controllers\\QualityDashboardController@itemAnalysis',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::BqI4OpMN8JAELPiG',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::RB2kEwJtowA4Wh8K' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtanalysis',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:70:"fn () => \\redirect()->route(\'cbt.quality.summary\', [\'view\' => \'html\'])";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011750000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::RB2kEwJtowA4Wh8K',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::Xh3MWAZta6kQ4r6d' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtanalisis',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:70:"fn () => \\redirect()->route(\'cbt.quality.summary\', [\'view\' => \'html\'])";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000117c0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::Xh3MWAZta6kQ4r6d',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::0YchOL9xiq37ug4W' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtcetak/kartupeserta',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:58:"fn () => \\redirect()->route(\'cbt.documents.kartu_peserta\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000117e0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::0YchOL9xiq37ug4W',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::alXIQTaQXKk6o8Dh' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtcetak/kartumeja',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:46:"fn () => \\redirect()->route(\'cbt.admin.cetak\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011800000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::alXIQTaQXKk6o8Dh',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::IIzCeSLeNaNz9zoz' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtcetak/absenpeserta',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:46:"fn () => \\redirect()->route(\'cbt.admin.cetak\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011820000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::IIzCeSLeNaNz9zoz',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::GYicYwOZzunHZLeQ' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtcetak/beritaacara',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:46:"fn () => \\redirect()->route(\'cbt.admin.cetak\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011840000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::GYicYwOZzunHZLeQ',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::5X5gOnhMdhsDUnQT' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtcetak/pesertaujian',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:46:"fn () => \\redirect()->route(\'cbt.admin.cetak\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011860000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::5X5gOnhMdhsDUnQT',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::57sEEpa3uIWCh0Q3' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtcetak/paktaintegritas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:46:"fn () => \\redirect()->route(\'cbt.admin.cetak\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011880000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::57sEEpa3uIWCh0Q3',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::8NUqmznIvG0MFGC1' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtcetak/pengawas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:46:"fn () => \\redirect()->route(\'cbt.admin.cetak\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000118a0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::8NUqmznIvG0MFGC1',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::paQw7geKRWourt6w' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/cekRemedial',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@cekRemedial',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@cekRemedial',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::paQw7geKRWourt6w',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::qqxO5y9OZwBbBiQx' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/mulaiRemedial',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@mulaiRemedial',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@mulaiRemedial',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::qqxO5y9OZwBbBiQx',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::TRciI71Cie2uoG37' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/getSoalRemedial',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@getSoalRemedial',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@getSoalRemedial',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::TRciI71Cie2uoG37',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::an6xRjJNx701rFaM' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/saveJawabanRemedial',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@saveJawabanRemedial',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@saveJawabanRemedial',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::an6xRjJNx701rFaM',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::exTysq9TC6R74AoL' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/selesaiRemedial',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:siswa',
        ),
        'uses' => 'App\\Http\\Controllers\\StudentExamController@selesaiRemedial',
        'controller' => 'App\\Http\\Controllers\\StudentExamController@selesaiRemedial',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::exTysq9TC6R74AoL',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::tJIuIcOhehXO8qxT' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtpraktik/monitor/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:68:"fn ($id) => \\redirect()->route(\'cbt.praktik.monitor\', [\'id\' => $id])";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000118c0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::tJIuIcOhehXO8qxT',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::5P8HbH93EQL7q3zn' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtsiswa/praktik',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:54:"fn () => \\redirect()->route(\'cbt.praktik_siswa.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011930000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::5P8HbH93EQL7q3zn',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::zAC5HbP9Y2EsFb5K' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtpraktik/templates',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:58:"fn () => \\redirect()->route(\'cbt.praktik.templates.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011950000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::zAC5HbP9Y2EsFb5K',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::Nb16co0sbnmDBjqV' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtpraktik',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:48:"fn () => \\redirect()->route(\'cbt.praktik.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011970000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::Nb16co0sbnmDBjqV',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::K6Yc57CYGyDS7tuu' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtjenis',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:57:"fn () => \\redirect()->route(\'cbt.admin.exam.jenis.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011990000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::K6Yc57CYGyDS7tuu',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::Y94w50EOjrxyQ1PS' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtsesi',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:56:"fn () => \\redirect()->route(\'cbt.admin.exam.sesi.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000119b0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::Y94w50EOjrxyQ1PS',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::s95GoSTDr7gYlpFL' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtruang',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:57:"fn () => \\redirect()->route(\'cbt.admin.exam.ruang.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000119d0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::s95GoSTDr7gYlpFL',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::Mvab4oVw9jvr7fWY' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtnomorpeserta',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:65:"fn () => \\redirect()->route(\'cbt.admin.exam.nomor_peserta.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"000000000000119f0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::Mvab4oVw9jvr7fWY',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::EiqUG1XsrYBpgPzU' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtsesisiswa',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:62:"fn () => \\redirect()->route(\'cbt.admin.exam.sesi_siswa.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011a10000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::EiqUG1XsrYBpgPzU',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::t0fuWC0rUbxQwZxc' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbtactivate',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:49:"fn () => \\redirect()->route(\'cbt.activate.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011a30000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::t0fuWC0rUbxQwZxc',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::bft8zV8wj4alycAT' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'dataguru',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@index',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@index',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::bft8zV8wj4alycAT',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::0c8k8l6pde5YhBb0' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'dataguru/list',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@list',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@list',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::0c8k8l6pde5YhBb0',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::6GIDFNJsE6C7hzpR' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'dataguru/data',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@data',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@data',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::6GIDFNJsE6C7hzpR',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::mW4hi1641AMc8NHy' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'dataguru/add',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@create',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@create',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::mW4hi1641AMc8NHy',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::L6YLloVX6u7prvmM' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'dataguru/create',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@store',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@store',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::L6YLloVX6u7prvmM',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::S4HtN7pTaPC8hBx5' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'dataguru/edit/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@edit',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@edit',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::S4HtN7pTaPC8hBx5',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::zdFFV5s4uq7s00MD' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'dataguru/save',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:236:"function (\\Illuminate\\Http\\Request $request) {
            $id = $request->input(\'id_guru\') ?? $request->input(\'id\');
            return \\app(\\App\\Http\\Controllers\\Master\\TeacherController::class)->update($request, (int) $id);
        }";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011ad0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::zdFFV5s4uq7s00MD',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::byYJx08AoiIIFTA1' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'dataguru/detail/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@detail',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@detail',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::byYJx08AoiIIFTA1',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::ogJtcAGFlyajQbHW' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'dataguru/editmapel/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@editMapel',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@editMapel',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::ogJtcAGFlyajQbHW',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::v0K9qUC7XPm15Dhw' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'dataguru/editjabatan/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@editMapel',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@editMapel',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::v0K9qUC7XPm15Dhw',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::npx7Qk3Mw1CwT35U' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'dataguru/saveJabatan',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@saveMapel',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@saveMapel',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::npx7Qk3Mw1CwT35U',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::4PHJSu90PgEcjM74' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'dataguru/getAssignmentSource',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@getAssignmentSource',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@getAssignmentSource',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::4PHJSu90PgEcjM74',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::0CcYinQWDBG5Tsyu' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'dataguru/delete',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:212:"function (\\Illuminate\\Http\\Request $request) {
            $id = (int) $request->input(\'id_guru\');
            return \\app(\\App\\Http\\Controllers\\Master\\TeacherController::class)->destroy($request, $id);
        }";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011b40000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::0CcYinQWDBG5Tsyu',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::DibkBo9AYwohl2B8' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'dataguru/forcedelete',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@forceDelete',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@forceDelete',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::DibkBo9AYwohl2B8',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::pcD8f9d1UtHRbDhQ' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'dataguru/hapus_semua',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@bulkDestroy',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@bulkDestroy',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::pcD8f9d1UtHRbDhQ',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::uFah98Bde7AGtdUP' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'dataguru/do_import',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@import',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@import',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::uFah98Bde7AGtdUP',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::N7HDMr5tkHU8UEJb' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'dataguru/downloadTemplate',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@downloadTemplate',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@downloadTemplate',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::N7HDMr5tkHU8UEJb',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::DqLfcHQBv7qeeGYj' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'dataguru/downloadData',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@downloadData',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@downloadData',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::DqLfcHQBv7qeeGYj',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::Pl0Jb5dhUsxSuQ1S' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'dataguru/save_signature',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@saveSignature',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@saveSignature',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::Pl0Jb5dhUsxSuQ1S',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::oznHnGf0FKLM9usH' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'dataguru/delete_ttd',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\TeacherController@deleteSignature',
        'controller' => 'App\\Http\\Controllers\\Master\\TeacherController@deleteSignature',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::oznHnGf0FKLM9usH',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::Paqutbv6FIWkTS5u' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'datasiswa',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@index',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@index',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::Paqutbv6FIWkTS5u',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::8KaAbhy63WLVjBQN' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'datasiswa/list',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@list',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@list',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::8KaAbhy63WLVjBQN',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::ke0tSijxPyliDRgJ' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'datasiswa/list',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@list',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@list',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::ke0tSijxPyliDRgJ',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::kt5AEodJJl3GUAid' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'datasiswa/add',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@create',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@create',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::kt5AEodJJl3GUAid',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::ozsLUlWjQ3cNMM2w' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'datasiswa/create',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@store',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@store',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::ozsLUlWjQ3cNMM2w',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::4hM7acZd6mIBfmaV' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'datasiswa/edit/{id}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@edit',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@edit',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::4hM7acZd6mIBfmaV',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::XIjIfqVWQELzpBZy' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'datasiswa/updateData',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:237:"function (\\Illuminate\\Http\\Request $request) {
            $id = $request->input(\'id_siswa\') ?? $request->input(\'id\');
            return \\app(\\App\\Http\\Controllers\\Master\\StudentController::class)->update($request, (int) $id);
        }";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011c30000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::XIjIfqVWQELzpBZy',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::OZPWdhqHhEIYx6yX' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'datasiswa/delete',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@delete',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@delete',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::OZPWdhqHhEIYx6yX',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::uEOw1dSbY7RvuCBC' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'datasiswa/do_import',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@import',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@import',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::uEOw1dSbY7RvuCBC',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::vnfdvhLzBhkdIohQ' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'datasiswa/downloadTemplate',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@downloadTemplate',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@downloadTemplate',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::vnfdvhLzBhkdIohQ',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::V53wD4TRLUQXIAfh' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'datasiswa/downloadData/{id_kelas}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@downloadData',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@downloadData',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::V53wD4TRLUQXIAfh',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::9I0m6WQD6GvrYiZH' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'datasiswa/uploadFile/{id_siswa}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@uploadFile',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@uploadFile',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::9I0m6WQD6GvrYiZH',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::B58Qo302Pg5blhJZ' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'datasiswa/editLogin',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => 'App\\Http\\Controllers\\Master\\StudentController@editLogin',
        'controller' => 'App\\Http\\Controllers\\Master\\StudentController@editLogin',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::B58Qo302Pg5blhJZ',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::fpw4OaCB0uao7knx' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'datakelas',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:59:"fn () => \\redirect()->route(\'cbt.admin.master.kelas.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011a50000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::fpw4OaCB0uao7knx',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::fkaB7ehKr0zkIopZ' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'datajurusan',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:61:"fn () => \\redirect()->route(\'cbt.admin.master.jurusan.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011cb0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::fkaB7ehKr0zkIopZ',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::IxhOeJydwM8S67tq' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'datamapel',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:59:"fn () => \\redirect()->route(\'cbt.admin.master.mapel.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011cd0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::IxhOeJydwM8S67tq',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::bFfr975tQRMlCB2h' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'datalogs',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:51:"fn () => \\redirect()->route(\'cbt.admin.logs.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011cf0000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::bFfr975tQRMlCB2h',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::ZssC3P0lAJwP6y4P' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'datalogs/getlog',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,guru,panitia',
        ),
        'uses' => '\\App\\Http\\Controllers\\AuditLogController@getLog',
        'controller' => '\\App\\Http\\Controllers\\AuditLogController@getLog',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::ZssC3P0lAJwP6y4P',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::fJ7MSq76RyD2w8dE' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
        1 => 'DELETE',
      ),
      'uri' => 'datalogs/hapuslog/{id?}',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
          2 => 'cbt.role:admin,panitia',
        ),
        'uses' => '\\App\\Http\\Controllers\\AuditLogController@hapusLog',
        'controller' => '\\App\\Http\\Controllers\\AuditLogController@hapusLog',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::fJ7MSq76RyD2w8dE',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::DDV6B4TzCApauMhF' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'settings',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:54:"fn () => \\redirect()->route(\'cbt.admin.setting.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011d10000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::DDV6B4TzCApauMhF',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::036FZLDqQgrZYy2X' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'dbmanager',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:53:"fn () => \\redirect()->route(\'cbt.admin.backup.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011d50000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::036FZLDqQgrZYy2X',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::7iWu38MEczhq6Fwl' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'dbclear',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'auth',
        ),
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:0:{}s:8:"function";s:54:"fn () => \\redirect()->route(\'cbt.admin.cleanup.index\')";s:5:"scope";s:37:"Illuminate\\Routing\\RouteFileRegistrar";s:4:"this";N;s:4:"self";s:32:"00000000000011d70000000000000000";}}',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'as' => 'generated::7iWu38MEczhq6Fwl',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.api.login' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/api/login',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\Api\\AuthApiController@login',
        'controller' => 'App\\Http\\Controllers\\Api\\AuthApiController@login',
        'as' => 'cbt.api.login',
        'namespace' => NULL,
        'prefix' => '/cbt/api',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.api.logout' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/api/logout',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
        ),
        'uses' => 'App\\Http\\Controllers\\Api\\AuthApiController@logout',
        'controller' => 'App\\Http\\Controllers\\Api\\AuthApiController@logout',
        'as' => 'cbt.api.logout',
        'namespace' => NULL,
        'prefix' => '/cbt/api',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.api.jadwal' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/api/jadwal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'api.token',
        ),
        'uses' => 'App\\Http\\Controllers\\Api\\ApiCbtController@jadwal',
        'controller' => 'App\\Http\\Controllers\\Api\\ApiCbtController@jadwal',
        'as' => 'cbt.api.jadwal',
        'namespace' => NULL,
        'prefix' => '/cbt/api',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.api.soal' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/api/soal',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'api.token',
          2 => 'throttle:120,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\Api\\ApiCbtController@soal',
        'controller' => '\\App\\Http\\Controllers\\Api\\ApiCbtController@soal',
        'as' => 'cbt.api.soal',
        'namespace' => NULL,
        'prefix' => '/cbt/api',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.api.save_jawaban' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/api/save-jawaban',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'api.token',
          2 => 'throttle:60,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\Api\\ApiCbtController@saveJawaban',
        'controller' => '\\App\\Http\\Controllers\\Api\\ApiCbtController@saveJawaban',
        'as' => 'cbt.api.save_jawaban',
        'namespace' => NULL,
        'prefix' => '/cbt/api',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.api.submit' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/api/submit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'api.token',
          2 => 'throttle:30,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\Api\\ApiCbtController@submit',
        'controller' => '\\App\\Http\\Controllers\\Api\\ApiCbtController@submit',
        'as' => 'cbt.api.submit',
        'namespace' => NULL,
        'prefix' => '/cbt/api',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.api.audit' => 
    array (
      'methods' => 
      array (
        0 => 'POST',
      ),
      'uri' => 'cbt/api/audit',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'api.token',
          2 => 'throttle:60,1',
        ),
        'uses' => '\\App\\Http\\Controllers\\Api\\ApiCbtController@audit',
        'controller' => '\\App\\Http\\Controllers\\Api\\ApiCbtController@audit',
        'as' => 'cbt.api.audit',
        'namespace' => NULL,
        'prefix' => '/cbt/api',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'cbt.api.ping' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'cbt/api/ping',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
          1 => 'api.token',
        ),
        'uses' => 'App\\Http\\Controllers\\Api\\ApiCbtController@ping',
        'controller' => 'App\\Http\\Controllers\\Api\\ApiCbtController@ping',
        'as' => 'cbt.api.ping',
        'namespace' => NULL,
        'prefix' => '/cbt/api',
        'where' => 
        array (
        ),
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'generated::2QdywApg9T8FMq9k' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'POST',
        2 => 'HEAD',
      ),
      'uri' => 'broadcasting/auth',
      'action' => 
      array (
        'middleware' => 
        array (
          0 => 'web',
        ),
        'uses' => '\\Illuminate\\Broadcasting\\BroadcastController@authenticate',
        'controller' => '\\Illuminate\\Broadcasting\\BroadcastController@authenticate',
        'namespace' => NULL,
        'prefix' => '',
        'where' => 
        array (
        ),
        'excluded_middleware' => 
        array (
          0 => 'Illuminate\\Foundation\\Http\\Middleware\\PreventRequestForgery',
        ),
        'as' => 'generated::2QdywApg9T8FMq9k',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'storage.local' => 
    array (
      'methods' => 
      array (
        0 => 'GET',
        1 => 'HEAD',
      ),
      'uri' => 'storage/{path}',
      'action' => 
      array (
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:3:{s:4:"disk";s:5:"local";s:6:"config";a:5:{s:6:"driver";s:5:"local";s:4:"root";s:64:"C:\\Users\\USER\\Documents\\GitHub\\cbt-flobamora\\storage\\app/private";s:5:"serve";b:1;s:5:"throw";b:0;s:6:"report";b:0;}s:12:"isProduction";b:0;}s:8:"function";s:323:"function (\\Illuminate\\Http\\Request $request, string $path) use ($disk, $config, $isProduction) {
                    return (new \\Illuminate\\Filesystem\\ServeFile(
                        $disk,
                        $config,
                        $isProduction
                    ))($request, $path);
                }";s:5:"scope";s:47:"Illuminate\\Filesystem\\FilesystemServiceProvider";s:4:"this";N;s:4:"self";s:32:"00000000000011f80000000000000000";}}',
        'as' => 'storage.local',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'path' => '.*',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
    'storage.local.upload' => 
    array (
      'methods' => 
      array (
        0 => 'PUT',
      ),
      'uri' => 'storage/{path}',
      'action' => 
      array (
        'uses' => 'O:55:"Laravel\\SerializableClosure\\UnsignedSerializableClosure":1:{s:12:"serializable";O:46:"Laravel\\SerializableClosure\\Serializers\\Native":5:{s:3:"use";a:3:{s:4:"disk";s:5:"local";s:6:"config";a:5:{s:6:"driver";s:5:"local";s:4:"root";s:64:"C:\\Users\\USER\\Documents\\GitHub\\cbt-flobamora\\storage\\app/private";s:5:"serve";b:1;s:5:"throw";b:0;s:6:"report";b:0;}s:12:"isProduction";b:0;}s:8:"function";s:325:"function (\\Illuminate\\Http\\Request $request, string $path) use ($disk, $config, $isProduction) {
                    return (new \\Illuminate\\Filesystem\\ReceiveFile(
                        $disk,
                        $config,
                        $isProduction
                    ))($request, $path);
                }";s:5:"scope";s:47:"Illuminate\\Filesystem\\FilesystemServiceProvider";s:4:"this";N;s:4:"self";s:32:"00000000000011fa0000000000000000";}}',
        'as' => 'storage.local.upload',
      ),
      'fallback' => false,
      'defaults' => 
      array (
      ),
      'wheres' => 
      array (
        'path' => '.*',
      ),
      'bindingFields' => 
      array (
      ),
      'lockSeconds' => NULL,
      'waitSeconds' => NULL,
      'withTrashed' => false,
    ),
  ),
)
);
