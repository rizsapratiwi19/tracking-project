<?php

namespace App\Libraries;

class Isian
{
    // Isian standar disimpan di kolom tabel permohonan; isian lain disimpan sebagai data tambahan
    public const STANDAR = ['uraian_permohonan', 'nama_pemohon', 'nama_kuasa', 'lokasi', 'no_hp', 'kelengkapan'];

    private const BATAS = ['nama_pemohon' => 150, 'nama_kuasa' => 150, 'no_hp' => 30];

    /** Kolom aktif sebuah kategori. $hanyaSaatRegister = hanya yang diisi Front Office saat register. */
    public static function kolomRegister(int $kategoriId, bool $hanyaSaatRegister): array
    {
        $query = \Config\Database::connect()->table('kolom_register')
            ->where('kategori_id', $kategoriId)
            ->where('aktif', 1);

        if ($hanyaSaatRegister) {
            $query->where('diisi_oleh_peran', null);
        }

        return $query->orderBy('urutan')->orderBy('id')->get()->getResultArray();
    }

    public static function tanggalValid(string $tanggal): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $tanggal);

        return $d !== false && $d->format('Y-m-d') === $tanggal;
    }

    /**
     * Membaca dan memeriksa isian. Mengembalikan [kolomStandar, dataTambahan, daftarKesalahan].
     */
    public static function baca(array $kolom, array $post): array
    {
        $standar  = [];
        $tambahan = [];
        $galat    = [];

        foreach ($kolom as $c) {
            $kunci  = $c['kunci'];
            $label  = $c['label'];
            $mentah = $post[$kunci] ?? null;

            if ($c['tipe'] === 'nomor_tanggal') {
                $m     = is_array($mentah) ? $mentah : [];
                $nomor = trim((string) ($m['nomor'] ?? ''));
                $tgl   = trim((string) ($m['tanggal'] ?? ''));
                $ket   = trim((string) ($m['keterangan'] ?? ''));

                if ($tgl !== '' && ! self::tanggalValid($tgl)) {
                    $galat[$kunci] = "{$label}: tanggal tidak valid.";
                    continue;
                }

                if (mb_strlen($nomor) > 100 || mb_strlen($ket) > 500) {
                    $galat[$kunci] = "{$label}: isian terlalu panjang.";
                    continue;
                }

                $kosong = ($nomor === '' && $tgl === '' && $ket === '');

                if ($kosong && $c['wajib']) {
                    $galat[$kunci] = "{$label} wajib diisi.";
                    continue;
                }

                $tambahan[$kunci] = $kosong ? '' : ['nomor' => $nomor, 'tanggal' => $tgl, 'keterangan' => $ket];
                continue;
            }

            $nilai = is_array($mentah) ? '' : trim((string) $mentah);

            if ($nilai === '') {
                if ($c['wajib']) {
                    $galat[$kunci] = "{$label} wajib diisi.";
                    continue;
                }
            } else {
                switch ($c['tipe']) {
                    case 'teks_panjang':
                        if (mb_strlen($nilai) > 2000) {
                            $galat[$kunci] = "{$label} terlalu panjang.";
                            continue 2;
                        }
                        break;

                    case 'angka':
                        $angka = str_replace(',', '.', $nilai);
                        if (! is_numeric($angka)) {
                            $galat[$kunci] = "{$label} harus berupa angka.";
                            continue 2;
                        }
                        $nilai = $angka;
                        break;

                    case 'tanggal':
                        if (! self::tanggalValid($nilai)) {
                            $galat[$kunci] = "{$label}: tanggal tidak valid.";
                            continue 2;
                        }
                        break;

                    case 'pilihan':
                        if ($kunci === 'kelengkapan') {
                            $opsi = ['lengkap', 'tidak_lengkap'];
                        } else {
                            $opsi = array_map('trim', preg_split('/\R/', (string) $c['pilihan']));
                        }
                        if (! in_array($nilai, $opsi, true)) {
                            $galat[$kunci] = "{$label}: pilihan tidak valid.";
                            continue 2;
                        }
                        break;

                    default:
                        if (mb_strlen($nilai) > (self::BATAS[$kunci] ?? 255)) {
                            $galat[$kunci] = "{$label} terlalu panjang.";
                            continue 2;
                        }
                }
            }

            if (in_array($kunci, self::STANDAR, true)) {
                $standar[$kunci] = $nilai;
            } else {
                $tambahan[$kunci] = $nilai;
            }
        }

        return [$standar, $tambahan, $galat];
    }

    /** Semua nilai sebuah berkas, dengan kunci kolom sebagai indeks. */
    public static function nilaiBerkas(array $p): array
    {
        $nilai = [];

        foreach (self::STANDAR as $k) {
            $nilai[$k] = $p[$k] ?? '';
        }

        $tambah = json_decode((string) ($p['data_tambahan'] ?? ''), true);

        if (is_array($tambah)) {
            $nilai = array_merge($nilai, $tambah);
        }

        return $nilai;
    }

    private static function tanggalIndo(?string $t): string
    {
        return ($t && self::tanggalValid($t)) ? date('d-m-Y', strtotime($t)) : '';
    }

    /** Teks yang ditampilkan untuk satu nilai kolom. */
    public static function teks(array $c, $nilai): string
    {
        if ($c['tipe'] === 'nomor_tanggal') {
            if (! is_array($nilai)) {
                return '-';
            }

            $bagian = array_filter([
                $nilai['nomor'] ?? '',
                self::tanggalIndo($nilai['tanggal'] ?? ''),
                $nilai['keterangan'] ?? '',
            ], fn ($b) => $b !== '');

            return $bagian ? implode(' / ', $bagian) : '-';
        }

        $nilai = is_array($nilai) ? '' : (string) $nilai;

        if ($nilai === '') {
            return '-';
        }

        if ($c['kunci'] === 'kelengkapan') {
            return $nilai === 'lengkap' ? 'Lengkap' : 'Tidak lengkap';
        }

        if ($c['tipe'] === 'tanggal') {
            return self::tanggalIndo($nilai) ?: $nilai;
        }

        return $nilai;
    }

    /** Daftar [label, teks] untuk ditampilkan di halaman berkas. */
    public static function tampilkan(array $kolom, array $p): array
    {
        $nilai = self::nilaiBerkas($p);
        $hasil = [];

        foreach ($kolom as $c) {
            $hasil[] = ['label' => $c['label'], 'teks' => self::teks($c, $nilai[$c['kunci']] ?? '')];
        }

        return $hasil;
    }

        /** Kolom yang tampil di rekap, sudah berurutan. */
    public static function kolomRekap(int $kategoriId): array
    {
        return \Config\Database::connect()->table('kolom_register')
            ->where('kategori_id', $kategoriId)
            ->where('aktif', 1)
            ->where('tampil_rekap', 1)
            ->orderBy('urutan')
            ->orderBy('id')
            ->get()
            ->getResultArray();
    }

    /** Kolom dengan kelompok_rekap yang sama dijadikan satu sel di rekap. */
    public static function susunRekap(array $kolom): array
    {
        $hasil  = [];
        $posisi = [];

        foreach ($kolom as $c) {
            $kelompok = trim((string) ($c['kelompok_rekap'] ?? ''));

            if ($kelompok === '') {
                $hasil[] = ['judul' => $c['label'], 'kolom' => [$c]];
                continue;
            }

            if (! isset($posisi[$kelompok])) {
                $posisi[$kelompok] = count($hasil);
                $hasil[]           = ['judul' => $kelompok, 'kolom' => []];
            }

            $hasil[$posisi[$kelompok]]['kolom'][] = $c;
        }

        return $hasil;
    }

    /** Contoh hasil: "Rabu, 5 November 2026". */
    public static function hariTanggal(?string $t): string
    {
        if (! $t || ! self::tanggalValid($t)) {
            return '';
        }

        $hari  = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulan = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                  7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
        $ts    = strtotime($t);

        return $hari[(int) date('w', $ts)] . ', ' . (int) date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    }

    /** Ringkasan perubahan data untuk catatan. */
    public static function ringkasPerubahan(array $kolom, array $lama, array $baru, ?string $tglLama, ?string $tglBaru): string
    {
        $baris = [];

        if ($tglLama !== $tglBaru) {
            $baris[] = 'Tanggal terima: ' . (self::tanggalIndo($tglLama) ?: '-') . ' → ' . (self::tanggalIndo($tglBaru) ?: '-');
        }

        foreach ($kolom as $c) {
            $a = $lama[$c['kunci']] ?? '';
            $b = $baru[$c['kunci']] ?? '';

            if (json_encode($a) !== json_encode($b)) {
                $baris[] = $c['label'] . ': ' . self::teks($c, $a) . ' → ' . self::teks($c, $b);
            }
        }

        return implode("\n", $baris);
    }
}