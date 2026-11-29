<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'Auth::pilihPeran');
$routes->get('login', 'Auth::pilihPeran');
$routes->get('login/(:segment)', 'Auth::formLogin/$1');
$routes->post('login/proses', 'Auth::proses');
$routes->get('logout', 'Auth::logout');
$routes->get('dashboard', 'Dashboard::index', ['filter' => 'auth']);
$routes->get('daftar', 'Daftar::index');
$routes->post('daftar', 'Daftar::simpan');

$routes->group('permohonan', ['filter' => 'auth:front_office'], function ($routes) {
    $routes->get('/', 'Dashboard::berkasPerizinan');
    $routes->get('tambah', 'Permohonan::tambah');
    $routes->post('simpan', 'Permohonan::simpan');
    $routes->get('ubah/(:num)', 'Permohonan::ubah/$1');
    $routes->post('perbarui/(:num)', 'Permohonan::perbarui/$1');
    $routes->post('batal/(:num)', 'Permohonan::batal/$1');
});

$routes->group('', ['filter' => 'auth'], function ($routes) {
    $routes->get('tugas', 'Berkas::tugas');
    $routes->get('berkas/(:num)', 'Berkas::detail/$1');
    $routes->post('berkas/(:num)/bagian', 'Berkas::selesaiBagian/$1');
    $routes->post('berkas/(:num)/teruskan', 'Berkas::teruskan/$1');
    $routes->post('berkas/(:num)/selesai', 'Berkas::selesaiBerkas/$1');
    $routes->get('berkas/(:num)/cetak', 'Berkas::cetak/$1');
    $routes->get('berkas-perizinan', 'Dashboard::berkasPerizinan');
    $routes->post('berkas/(:num)/alihkan', 'Berkas::alihkan/$1');
    $routes->post('pengingat/kirim', 'Pengingat::kirim');
    $routes->post('pengingat/(\d+)/baca', 'Pengingat::baca/$1');
    $routes->get('profil-saya', 'ProfilSaya::index');
    $routes->post('profil-saya/simpan', 'ProfilSaya::simpan');
    $routes->get('persetujuan-akun', 'Persetujuan::index');
    $routes->post('persetujuan-akun/(\d+)/setujui', 'Persetujuan::setujui/$1');
    $routes->post('persetujuan-akun/(\d+)/tolak', 'Persetujuan::tolak/$1');
});

$routes->group('admin', ['filter' => 'auth:admin', 'namespace' => 'App\Controllers\Admin'], function ($routes) {
    $routes->get('jenis-izin', 'JenisIzin::index');
    $routes->get('jenis-izin/tambah', 'JenisIzin::tambah');
    $routes->post('jenis-izin/simpan', 'JenisIzin::simpan');
    $routes->get('jenis-izin/ubah/(:num)', 'JenisIzin::ubah/$1');
    $routes->post('jenis-izin/perbarui/(:num)', 'JenisIzin::perbarui/$1');
    $routes->post('jenis-izin/status/(:num)', 'JenisIzin::status/$1');
    $routes->post('jenis-izin/hapus/(:num)', 'JenisIzin::hapus/$1');

    $routes->get('pengguna', 'Pengguna::index');
    $routes->get('pengguna/tambah', 'Pengguna::tambah');
    $routes->post('pengguna/simpan', 'Pengguna::simpan');
    $routes->get('pengguna/ubah/(:num)', 'Pengguna::ubah/$1');
    $routes->post('pengguna/perbarui/(:num)', 'Pengguna::perbarui/$1');
    $routes->post('pengguna/status/(:num)', 'Pengguna::status/$1');
    $routes->post('pengguna/hapus/(:num)', 'Pengguna::hapus/$1');    

    $routes->get('kegiatan', 'Kegiatan::index');
    $routes->post('kegiatan/tambah', 'Kegiatan::tambah');
    $routes->post('kegiatan/(:num)/ubah', 'Kegiatan::ubah/$1');
    $routes->post('kegiatan/(:num)/status', 'Kegiatan::status/$1');
});

$routes->group('admin', ['filter' => 'auth:admin,front_office', 'namespace' => 'App\Controllers\Admin'], function ($routes) {
    $routes->get('format-register', 'FormatRegister::index');
    $routes->get('format-register/kategori/tambah', 'FormatRegister::kategoriTambah');
    $routes->post('format-register/kategori/simpan', 'FormatRegister::kategoriSimpan');
    $routes->get('format-register/kategori/ubah/(:num)', 'FormatRegister::kategoriUbah/$1');
    $routes->post('format-register/kategori/perbarui/(:num)', 'FormatRegister::kategoriPerbarui/$1');
    $routes->post('format-register/kategori/status/(:num)', 'FormatRegister::kategoriStatus/$1');
    $routes->post('format-register/kategori/hapus/(:num)', 'FormatRegister::kategoriHapus/$1');
    $routes->get('format-register/editor/(:num)', 'FormatRegister::editor/$1');
    $routes->post('format-register/ajax/tambah', 'FormatRegister::ajaxTambah');
    $routes->post('format-register/ajax/nama', 'FormatRegister::ajaxNama');
    $routes->post('format-register/ajax/geser', 'FormatRegister::ajaxGeser');
    $routes->post('format-register/ajax/aktif', 'FormatRegister::ajaxAktif');
    $routes->post('format-register/ajax/hapus', 'FormatRegister::ajaxHapus');
    $routes->get('format-register/kategori/(:num)', 'FormatRegister::kolom/$1');
    $routes->get('format-register/kategori/(:num)/kolom/tambah', 'FormatRegister::kolomTambah/$1');
    $routes->post('format-register/kategori/(:num)/kolom/simpan', 'FormatRegister::kolomSimpan/$1');
    $routes->get('format-register/kolom/ubah/(:num)', 'FormatRegister::kolomUbah/$1');
    $routes->post('format-register/kolom/perbarui/(:num)', 'FormatRegister::kolomPerbarui/$1');
    $routes->post('format-register/kolom/status/(:num)', 'FormatRegister::kolomStatus/$1');
});