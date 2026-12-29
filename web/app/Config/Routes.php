<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('masuk', 'Masuk::index');
$routes->post('masuk', 'Masuk::proses');
$routes->post('keluar', 'Masuk::keluar');
$routes->get('pasang', 'Pasang::index');
$routes->post('pasang', 'Pasang::proses');

// Semua peran. Akun petani hanya melihat datanya sendiri (dibatasi di controller).
$routes->group('', ['filter' => 'masuk'], static function ($routes) {
    $routes->get('/', 'Dasbor::index');
    $routes->get('akun', 'Akun::index');
    $routes->post('akun', 'Akun::simpan');

    $routes->get('petani/(:num)', 'Petani::lihat/$1');
    $routes->get('peta', 'Peta::index');
    $routes->get('peta/data', 'Peta::data');
    $routes->get('lahan', 'Lahan::index');
    $routes->get('lahan/cari', 'Lahan::cari');
    $routes->get('lahan/(:num)', 'Lahan::lihat/$1');
    $routes->get('panen', 'Panen::index');
    $routes->get('panen/tambah', 'Panen::formulir');
    $routes->post('panen/simpan', 'Panen::simpan');
    $routes->get('biaya', 'Biaya::index');
    $routes->get('biaya/tambah', 'Biaya::formulir');
    $routes->post('biaya/simpan', 'Biaya::simpan');
    $routes->get('musim', 'Musim::index');
    $routes->get('musim/tambah', 'Musim::formulir');
    $routes->post('musim/simpan', 'Musim::simpan');
    $routes->get('musim/(:num)', 'Musim::lihat/$1');
    $routes->get('musim/(:num)/rencana', 'Musim::rencana/$1');
    $routes->post('musim/(:num)/rencana', 'Musim::simpanRencana/$1');
    $routes->post('musim/(:num)/selesai', 'Musim::selesai/$1');
    $routes->get('kegiatan', 'Kegiatan::index');
    $routes->get('kegiatan/tambah', 'Kegiatan::formulir');
    $routes->post('kegiatan/simpan', 'Kegiatan::simpan');
    $routes->get('kegiatan/(:num)', 'Kegiatan::lihat/$1');
    $routes->get('foto/(:num)', 'Foto::tampil/$1');
    $routes->post('foto/(kegiatan|panen|biaya)/(:num)', 'Foto::tambah/$1/$2');
    $routes->get('panen/(:num)', 'Panen::lihat/$1');
    $routes->get('biaya/(:num)', 'Biaya::lihat/$1');
    $routes->get('laporan/laba-rugi', 'Laporan::lihat/laba-rugi');
    $routes->get('pemodalan', 'Pemodalan::index');
    $routes->get('pemodalan/tambah', 'Pemodalan::formulir');
    $routes->post('pemodalan/simpan', 'Pemodalan::simpan');
    $routes->get('pemodalan/(:num)', 'Pemodalan::lihat/$1');
});

// Petugas dan admin.
$routes->group('', ['filter' => 'masuk:admin,petugas'], static function ($routes) {
    $routes->get('petani', 'Petani::index');
    $routes->get('petani/cari', 'Petani::cari');
    $routes->get('petani/tambah', 'Petani::formulir');
    $routes->get('petani/(:num)/ubah', 'Petani::formulir/$1');
    $routes->post('petani/simpan', 'Petani::simpan');
    $routes->get('laporan', 'Laporan::index');
    $routes->get('laporan/(:segment)', 'Laporan::lihat/$1');
    $routes->get('lahan/tambah', 'Lahan::formulir');
    $routes->get('lahan/(:num)/ubah', 'Lahan::formulir/$1');
    $routes->post('lahan/simpan', 'Lahan::simpan');
    $routes->get('panen/(:num)/ubah', 'Panen::formulir/$1');
    $routes->get('musim/(:num)/ubah', 'Musim::formulir/$1');
    $routes->post('musim/susun', 'Musim::susun');
    $routes->get('kegiatan/(:num)/ubah', 'Kegiatan::formulir/$1');
    $routes->get('biaya/(:num)/ubah', 'Biaya::formulir/$1');
    $routes->get('pemodalan/(:num)/ubah', 'Pemodalan::formulir/$1');
    $routes->post('pemodalan/(:num)/angsuran', 'Pemodalan::angsuran/$1');
    $routes->get('kas', 'Kas::index');
    $routes->get('acuan/(:segment)', 'Acuan::index/$1');
    $routes->get('acuan/(:segment)/tambah', 'Acuan::formulir/$1');
    $routes->get('acuan/(:segment)/(:num)/ubah', 'Acuan::formulir/$1/$2');
    $routes->post('acuan/(:segment)/simpan', 'Acuan::simpan/$1');
});

// Khusus admin: keputusan modal, penghapusan, dan pengguna.
$routes->group('', ['filter' => 'masuk:admin'], static function ($routes) {
    $routes->get('kas/tambah', 'Kas::formulir');
    $routes->post('kas/simpan', 'Kas::simpan');
    $routes->post('kas/(:num)/hapus', 'Kas::hapus/$1');
    $routes->post('pemodalan/(:num)/putusan', 'Pemodalan::putusan/$1');
    $routes->post('pemodalan/(:num)/cairkan', 'Pemodalan::cairkan/$1');
    $routes->post('pemodalan/(:num)/batal-sisa', 'Pemodalan::batalSisa/$1');
    $routes->post('pemodalan/(:num)/selesai', 'Pemodalan::selesai/$1');
    $routes->post('angsuran/(:num)/hapus', 'Pemodalan::hapusAngsuran/$1');
    $routes->post('petani/(:num)/hapus', 'Petani::hapus/$1');
    $routes->post('lahan/(:num)/hapus', 'Lahan::hapus/$1');
    $routes->post('panen/(:num)/hapus', 'Panen::hapus/$1');
    $routes->post('musim/(:num)/hapus', 'Musim::hapus/$1');
    $routes->post('kegiatan/(:num)/hapus', 'Kegiatan::hapus/$1');
    $routes->post('foto/(:num)/hapus', 'Foto::hapus/$1');
    $routes->post('biaya/(:num)/hapus', 'Biaya::hapus/$1');
    $routes->post('pemodalan/(:num)/hapus', 'Pemodalan::hapus/$1');
    $routes->post('acuan/(:segment)/(:num)/hapus', 'Acuan::hapus/$1/$2');
    $routes->get('pengguna', 'Pengguna::index');
    $routes->get('pengguna/tambah', 'Pengguna::formulir');
    $routes->get('pengguna/(:num)/ubah', 'Pengguna::formulir/$1');
    $routes->post('pengguna/simpan', 'Pengguna::simpan');
    $routes->get('riwayat', 'Pengguna::riwayat');
    $routes->get('pembaruan', 'Pembaruan::index');
    $routes->post('pembaruan', 'Pembaruan::pasang');
    $routes->get('pembaruan/selesai', 'Pembaruan::selesai');
});
