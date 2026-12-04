<?php

/*
|--------------------------------------------------------------------------
| Katalog Otorisasi Terpusat (Tim 4)
|--------------------------------------------------------------------------
|
| Seluruh menu dan tindakan penting didaftarkan di sini. Halaman Manajemen
| Otorisasi, sidebar, dan pemeriksaan backend membaca katalog yang sama agar
| penambahan menu baru tidak perlu mengubah daftar checkbox di banyak tempat.
|
| Modul baru cukup ditambahkan pada config/simlji.php. Selama slug modul
| memiliki "table" dan "title", modul tersebut otomatis masuk katalog. Jika
| perlu kelompok/aksi khusus, tambahkan entri pada "modules" di bawah.
|
*/

return [
    'super_role' => 'super_admin',

    'groups' => [
        'hr' => ['label' => 'HR & Absensi', 'order' => 10],
        'mitra' => ['label' => 'Mitra & Klien', 'order' => 20],
        'penjualan' => ['label' => 'Penjualan & Kontrak', 'order' => 30],
        'keuangan' => ['label' => 'Keuangan, Pengeluaran & Utang', 'order' => 40],
        'operasional' => ['label' => 'Operasional & Aset', 'order' => 50],
        'laporan' => ['label' => 'Laporan & Analisis', 'order' => 60],
        'sistem' => ['label' => 'Rancangan & Pengaturan Sistem', 'order' => 70],
    ],

    /*
    | Kelompok menu untuk setiap modul. Modul yang tidak terdaftar otomatis
    | masuk kelompok "operasional" agar tetap dapat diotorisasi.
    */
    'modules' => [
        'employees' => ['group' => 'hr', 'icon' => '♙'],
        'attendances' => ['group' => 'hr', 'icon' => '◷'],
        'payrolls' => ['group' => 'hr', 'icon' => 'Rp'],
        'activities' => ['group' => 'hr', 'icon' => '☷'],
        'clients' => ['group' => 'mitra', 'icon' => '♧'],
        // Slug ini disiapkan untuk Tim 2. Begitu config/simlji.php memuat
        // "partners", menu otomatis muncul di katalog tanpa ubah kode Tim 4.
        'partners' => ['group' => 'mitra', 'icon' => '♢'],
        'orders' => ['group' => 'penjualan', 'icon' => '▤'],
        'contracts' => ['group' => 'penjualan', 'icon' => '▣'],
        'invoices' => ['group' => 'keuangan', 'icon' => '▧'],
        'expenses' => ['group' => 'keuangan', 'icon' => '↗'],
        'expense_categories' => ['group' => 'keuangan', 'icon' => '◈'],
        'money_debts' => ['group' => 'keuangan', 'icon' => '⇤'],
        'goods_debts' => ['group' => 'keuangan', 'icon' => '▣'],
        'assets' => ['group' => 'operasional', 'icon' => '▦'],
        'legal_documents' => ['group' => 'operasional', 'icon' => '⌑'],
    ],

    /*
    | Menu sistem yang bukan modul CRUD.
    | "route" diisi nama route Laravel; "roles" menjadi hak default per peran
    | saat akun dibuat/diubah perannya. Hak tersebut tetap dapat diubah per
    | akun melalui Manajemen Otorisasi.
    */
    'system' => [
        'reports' => [
            'label' => 'Laporan Terpadu',
            'group' => 'laporan',
            'route' => 'reports.index',
            'active' => 'reports.*',
            'icon' => '◫',
            'roles' => ['super_admin', 'director', 'finance'],
            'actions' => [
                'export' => ['label' => 'Ekspor Laporan', 'roles' => ['super_admin', 'director', 'finance']],
            ],
        ],
        'final_report' => [
            'label' => 'Laporan Akhir',
            'group' => 'laporan',
            'route' => 'reports.final',
            'active' => 'reports.final',
            'icon' => '◎',
            'roles' => ['super_admin', 'director', 'finance'],
        ],
        'profit-loss' => [
            'label' => 'Laporan Laba/Rugi',
            'group' => 'laporan',
            'route' => 'profit-loss',
            'active' => 'profit-loss',
            'icon' => '◫',
            'roles' => ['super_admin', 'director', 'finance'],
        ],
        'system_design' => [
            'label' => 'Rancangan Sistem',
            'group' => 'sistem',
            'route' => 'system-design.index',
            'active' => 'system-design.*',
            'icon' => '⌘',
            'roles' => ['super_admin'],
        ],
        'authorization' => [
            'label' => 'Manajemen Otorisasi',
            'group' => 'sistem',
            'route' => 'authorization.index',
            'active' => 'authorization.*',
            'icon' => '⚿',
            'roles' => ['super_admin'],
        ],
        'users' => [
            'label' => 'Pengguna Sistem',
            'group' => 'sistem',
            'route' => 'users.index',
            'active' => 'users.*',
            'icon' => '♙',
            'roles' => ['super_admin'],
        ],
        'settings' => [
            'label' => 'Pengaturan',
            'group' => 'sistem',
            'route' => 'settings.attendance',
            'active' => 'settings.*',
            'icon' => '⚙',
            'roles' => ['super_admin'],
        ],
    ],

    /*
    | Label tindakan penting. Tindakan ini sengaja terpisah dari hak menu:
    | akun dapat diberi akses melihat menu Gaji tanpa otomatis berhak
    | menyetujui slip gaji.
    */
    'action_labels' => [
        'create' => 'Tambah',
        'update' => 'Ubah',
        'delete' => 'Hapus',
        'submit' => 'Ajukan',
        'approve' => 'Setujui',
        'pay' => 'Bayar / Tandai Dibayar',
        'return' => 'Kembalikan ke Draft',
        'cancel' => 'Batalkan',
        'download' => 'Unduh Lampiran',
        'export' => 'Ekspor',
    ],
];