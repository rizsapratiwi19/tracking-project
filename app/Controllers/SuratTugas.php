<?php

namespace App\Controllers;

class SuratTugas extends BaseController
{
    private const KEDUDUKAN = [
        'Ketua', 'Sekretaris', 'Koordinator Tim', 'Koordinator Teknis', 'Tim Teknis', 'Pendamping Tim',
    ];

    public function baru(int $permohonanId)
    {
        $p = $this->cariBerkas($permohonanId);

        if (! $p) {
            return redirect()->to(site_url('permohonan'))->with('error', 'Berkas tidak ditemukan.');
        }

        return $this->tampilForm($p, null);
    }

    public function simpan(int $permohonanId)
    {
        $p = $this->cariBerkas($permohonanId);

        if (! $p) {
            return redirect()->to(site_url('permohonan'))->with('error', 'Berkas tidak ditemukan.');
        }

        return $this->proses($p, null);
    }

    public function ubah(int $id)
    {
        $surat = $this->cariSurat($id);
        $p     = $surat ? $this->cariBerkas((int) $surat['permohonan_id']) : null;

        if (! $surat || ! $p) {
            return redirect()->to(site_url('permohonan'))->with('error', 'Surat tugas tidak ditemukan.');
        }

        return $this->tampilForm($p, $surat);
    }

    public function perbarui(int $id)
    {
        $surat = $this->cariSurat($id);
        $p     = $surat ? $this->cariBerkas((int) $surat['permohonan_id']) : null;

        if (! $surat || ! $p) {
            return redirect()->to(site_url('permohonan'))->with('error', 'Surat tugas tidak ditemukan.');
        }

        return $this->proses($p, $surat);
    }

    public function hapus(int $id)
    {
        $db    = db_connect();
        $surat = $this->cariSurat($id);

        if (! $surat) {
            return redirect()->to(site_url('permohonan'))->with('error', 'Surat tugas tidak ditemukan.');
        }

        $db->transStart();
        $db->table('surat_tugas_anggota')->where('surat_tugas_id', $id)->delete();
        $db->table('surat_tugas')->where('id', $id)->delete();
        $db->transComplete();

        return redirect()->to(site_url('berkas/' . $surat['permohonan_id']))
            ->with('sukses', 'Surat tugas ' . $surat['nomor'] . ' dihapus.');
    }

    public function cetak(int $id)
    {
        $data = $this->dataCetak($id);

        if (! $data) {
            return redirect()->to(site_url('permohonan'))->with('error', 'Surat tugas tidak ditemukan.');
        }

        return view('surat_tugas/cetak', $data + ['mode' => 'cetak', 'kertas' => $this->kertas()]);
    }

    public function unduh(int $id)
    {
        $data = $this->dataCetak($id);

        if (! $data) {
            return redirect()->to(site_url('permohonan'))->with('error', 'Surat tugas tidak ditemukan.');
        }

        $html = view('surat_tugas/cetak', $data + ['mode' => 'word', 'kertas' => $this->kertas()]);
        $nama = 'Surat-Tugas-' . trim(preg_replace('/[^A-Za-z0-9]+/', '-', (string) $data['surat']['nomor']), '-') . '.doc';

        return $this->response
            ->setHeader('Content-Type', 'application/msword; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $nama . '"')
            ->setBody("\xEF\xBB\xBF" . $html);
    }

    // Ukuran kertas dari ?kertas=a4 atau ?kertas=f4 (bawaan A4)
    private function kertas(): string
    {
        return $this->request->getGet('kertas') === 'f4' ? 'f4' : 'a4';
    }

    private function dataCetak(int $id): ?array
    {
        $surat = $this->cariSurat($id);
        $p     = $surat ? $this->cariBerkas((int) $surat['permohonan_id']) : null;

        if (! $surat || ! $p) {
            return null;
        }

        $anggota = db_connect()->table('surat_tugas_anggota')
            ->where('surat_tugas_id', $id)->orderBy('urutan', 'ASC')
            ->get()->getResultArray();

        return ['surat' => $surat, 'p' => $p, 'anggota' => $anggota];
    }

    private function cariBerkas(int $id): ?array
    {
        return db_connect()->table('permohonan p')
            ->select('p.*, j.nama AS nama_jenis')
            ->join('jenis_izin j', 'j.id = p.jenis_izin_id', 'left')
            ->where('p.id', $id)
            ->get()->getRowArray() ?: null;
    }

    private function cariSurat(int $id): ?array
    {
        return db_connect()->table('surat_tugas')->where('id', $id)->get()->getRowArray() ?: null;
    }

    private function kalimatTugas(array $p): string
    {
        $uraian  = trim((string) ($p['uraian_permohonan'] ?? ''));
        $objek   = $uraian !== '' ? $uraian : (string) ($p['nama_jenis'] ?? '');
        $kalimat = 'Melakukan pemeriksaan terhadap permohonan ' . $objek
            . ' permohonan Sdr. ' . trim((string) ($p['nama_pemohon'] ?? ''));

        $lokasi = trim((string) ($p['lokasi'] ?? ''));

        if ($lokasi !== '') {
            $kalimat .= ' yang terletak di ' . $lokasi;
        }

        return $kalimat . '.';
    }

    // Template nomor: B/800.1.11.1/<urut>/ST/PTSP/<tahun>. Urutan = nomor terbesar tahun itu + 1.
    private function nomorBerikut(int $tahun): string
    {
        $baris = db_connect()->table('surat_tugas')->select('nomor')
            ->like('nomor', '/ST/PTSP/' . $tahun, 'before')
            ->get()->getResultArray();

        $maks = 0;

        foreach ($baris as $b) {
            if (preg_match('#^B/800\.1\.11\.1/(\d+)/ST/PTSP/' . $tahun . '$#', trim((string) $b['nomor']), $m)) {
                $maks = max($maks, (int) $m[1]);
            }
        }

        return 'B/800.1.11.1/' . ($maks > 0 ? $maks + 1 : 'xxx') . '/ST/PTSP/' . $tahun;
    }

    private function tampilForm(array $p, ?array $surat)
    {
        $db       = db_connect();
        $terakhir = $db->table('surat_tugas')->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();

        if ($surat) {
            $nilai  = $surat;
            $sumber = (int) $surat['id'];
        } else {
            $nilai = [
                'nomor'                 => $this->nomorBerikut((int) date('Y')),
                'tanggal_ditetapkan'    => date('Y-m-d'),
                'tempat_ditetapkan'     => $terakhir['tempat_ditetapkan'] ?? 'Singkawang',
                'dasar'                 => $terakhir['dasar'] ?? '',
                'untuk_tugas'           => $this->kalimatTugas($p),
                'tempat_tujuan'         => '',
                'lama_penugasan'        => '1 (Satu) Hari',
                'tanggal_berangkat'     => '',
                'tanggal_kembali'       => '',
                'penandatangan_nama'    => $terakhir['penandatangan_nama'] ?? '',
                'penandatangan_pangkat' => $terakhir['penandatangan_pangkat'] ?? '',
                'penandatangan_nip'     => $terakhir['penandatangan_nip'] ?? '',
            ];
            $sumber = $terakhir ? (int) $terakhir['id'] : 0;
        }

        $baris = [];

        if ($sumber) {
            $rows = $db->table('surat_tugas_anggota')
                ->select('anggota_id, kedudukan, nama, nip, jabatan')
                ->where('surat_tugas_id', $sumber)
                ->orderBy('urutan', 'ASC')
                ->get()->getResultArray();

            foreach ($rows as $b) {
                $baris[] = [
                    'anggota_id' => $b['anggota_id'] !== null ? (int) $b['anggota_id'] : 'manual',
                    'kedudukan'  => $b['kedudukan'],
                    'nama'       => $b['nama'],
                    'nip'        => $b['nip'],
                    'jabatan'    => $b['jabatan'],
                ];
            }
        }

        $idBaris = [];

        foreach ($baris as $b) {
            if (is_int($b['anggota_id'])) {
                $idBaris[] = $b['anggota_id'];
            }
        }

        $q = $db->table('anggota_tim')->select('id, nama, nip, jabatan, kedudukan_default')->groupStart()->where('aktif', 1);

        if ($idBaris) {
            $q->orWhereIn('id', $idBaris);
        }

        $anggotaJs = [];

        foreach ($q->groupEnd()->orderBy('nama', 'ASC')->get()->getResultArray() as $a) {
            $anggotaJs[] = [
                'id'        => (int) $a['id'],
                'nama'      => $a['nama'],
                'nip'       => $a['nip'],
                'jabatan'   => $a['jabatan'],
                'kedudukan' => $a['kedudukan_default'],
            ];
        }

        return view('surat_tugas/form', [
            'p'         => $p,
            'surat'     => $surat,
            'nilai'     => $nilai,
            'baris'     => $baris,
            'anggotaJs' => $anggotaJs,
            'kedudukan' => self::KEDUDUKAN,
        ]);
    }

    private function proses(array $p, ?array $surat)
    {
        $db  = db_connect();
        $req = $this->request;

        $balik = $surat === null
            ? redirect()->to(site_url('berkas/' . $p['id'] . '/surat-tugas/baru'))
            : redirect()->to(site_url('surat-tugas/' . $surat['id'] . '/ubah'));

        $aturan = [
            'nomor'                 => ['label' => 'Nomor surat', 'rules' => 'required|max_length[100]'],
            'tanggal_ditetapkan'    => ['label' => 'Tanggal ditetapkan', 'rules' => 'required|valid_date[Y-m-d]'],
            'tempat_ditetapkan'     => ['label' => 'Tempat ditetapkan', 'rules' => 'required|max_length[100]'],
            'dasar'                 => ['label' => 'Dasar', 'rules' => 'required'],
            'untuk_tugas'           => ['label' => 'Untuk tugas', 'rules' => 'required'],
            'tempat_tujuan'         => ['label' => 'Tempat tujuan', 'rules' => 'required|max_length[150]'],
            'lama_penugasan'        => ['label' => 'Lama penugasan', 'rules' => 'required|max_length[50]'],
            'tanggal_berangkat'     => ['label' => 'Tanggal berangkat', 'rules' => 'permit_empty|valid_date[Y-m-d]'],
            'tanggal_kembali'       => ['label' => 'Tanggal harus kembali', 'rules' => 'permit_empty|valid_date[Y-m-d]'],
            'penandatangan_nama'    => ['label' => 'Nama penandatangan', 'rules' => 'required|max_length[150]'],
            'penandatangan_pangkat' => ['label' => 'Pangkat penandatangan', 'rules' => 'permit_empty|max_length[100]'],
            'penandatangan_nip'     => ['label' => 'NIP penandatangan', 'rules' => 'permit_empty|max_length[30]'],
        ];

        $galat = [];

        if (! $this->validate($aturan)) {
            $galat = array_values($this->validator->getErrors());
        }

        $nomor = trim((string) $req->getPost('nomor'));

        if ($nomor !== '') {
            if (stripos($nomor, 'xxx') !== false) {
                $galat[] = 'Nomor surat masih berisi "xxx". Ganti dengan nomor urut yang sebenarnya.';
            }

            $q = $db->table('surat_tugas')->where('nomor', $nomor);

            if ($surat) {
                $q->where('id !=', $surat['id']);
            }

            if ($q->countAllResults() > 0) {
                $galat[] = 'Nomor surat ' . $nomor . ' sudah dipakai surat tugas lain.';
            }
        }

        $berangkat = (string) $req->getPost('tanggal_berangkat');
        $kembali   = (string) $req->getPost('tanggal_kembali');

        if ($berangkat !== '' && $kembali !== '' && $kembali < $berangkat) {
            $galat[] = 'Tanggal harus kembali tidak boleh sebelum tanggal berangkat.';
        }

        // Daftar anggota tim: dari dropdown (anggota_id = angka) atau diketik manual (anggota_id = "manual")
        $ids    = (array) $req->getPost('anggota_id');
        $ked    = (array) $req->getPost('kedudukan');
        $mNama  = (array) $req->getPost('m_nama');
        $mNip   = (array) $req->getPost('m_nip');
        $mJab   = (array) $req->getPost('m_jabatan');
        $sudah  = [];
        $input  = [];

        foreach ($ids as $i => $aid) {
            $aid = trim((string) $aid);
            $k   = (string) ($ked[$i] ?? '');
            $k   = in_array($k, self::KEDUDUKAN, true) ? $k : 'Tim Teknis';

            if ($aid === 'manual') {
                $nm = trim((string) ($mNama[$i] ?? ''));

                if ($nm === '') {
                    $galat[] = 'Nama anggota yang diketik manual tidak boleh kosong.';
                    continue;
                }

                $input[] = [
                    'anggota_id' => null,
                    'kedudukan'  => $k,
                    'nama'       => mb_substr($nm, 0, 150),
                    'nip'        => mb_substr(trim((string) ($mNip[$i] ?? '')), 0, 30),
                    'jabatan'    => mb_substr(trim((string) ($mJab[$i] ?? '')), 0, 255),
                ];
                continue;
            }

            $aid = (int) $aid;

            if ($aid === 0) {
                continue;
            }

            if (isset($sudah[$aid])) {
                $galat[] = 'Anggota yang sama dipilih lebih dari satu kali.';
                continue;
            }

            $sudah[$aid] = true;
            $input[]     = ['anggota_id' => $aid, 'kedudukan' => $k];
        }

        if (! $input) {
            $galat[] = 'Pilih atau ketik minimal satu anggota tim.';
        }

        $dataAnggota = [];

        if ($sudah) {
            foreach ($db->table('anggota_tim')->whereIn('id', array_keys($sudah))->get()->getResultArray() as $a) {
                $dataAnggota[(int) $a['id']] = $a;
            }

            if (count($dataAnggota) !== count($sudah)) {
                $galat[] = 'Ada anggota tim yang tidak ditemukan. Muat ulang halaman lalu coba lagi.';
            }
        }

        if ($galat) {
            return $balik->withInput()->with('error', implode(' ', array_unique($galat)));
        }

        $data = [
            'permohonan_id'         => (int) $p['id'],
            'nomor'                 => $nomor,
            'tanggal_ditetapkan'    => (string) $req->getPost('tanggal_ditetapkan'),
            'tempat_ditetapkan'     => trim((string) $req->getPost('tempat_ditetapkan')),
            'dasar'                 => trim((string) $req->getPost('dasar')),
            'untuk_tugas'           => trim((string) $req->getPost('untuk_tugas')),
            'tempat_tujuan'         => trim((string) $req->getPost('tempat_tujuan')),
            'lama_penugasan'        => trim((string) $req->getPost('lama_penugasan')),
            'tanggal_berangkat'     => $berangkat !== '' ? $berangkat : null,
            'tanggal_kembali'       => $kembali !== '' ? $kembali : null,
            'penandatangan_nama'    => trim((string) $req->getPost('penandatangan_nama')),
            'penandatangan_pangkat' => trim((string) $req->getPost('penandatangan_pangkat')) ?: null,
            'penandatangan_nip'     => trim((string) $req->getPost('penandatangan_nip')) ?: null,
            'updated_at'            => date('Y-m-d H:i:s'),
        ];

        $db->transStart();

        if ($surat === null) {
            $data['dibuat_oleh'] = (int) session()->get('user_id');
            $data['created_at']  = date('Y-m-d H:i:s');
            $db->table('surat_tugas')->insert($data);
            $suratId = (int) $db->insertID();
        } else {
            $suratId = (int) $surat['id'];
            $db->table('surat_tugas')->where('id', $suratId)->update($data);
            $db->table('surat_tugas_anggota')->where('surat_tugas_id', $suratId)->delete();
        }

        $urutan = 0;
        $rows   = [];

        foreach ($input as $r) {
            if ($r['anggota_id'] !== null) {
                $a = $dataAnggota[$r['anggota_id']];
                $r['nama']    = $a['nama'];
                $r['nip']     = $a['nip'];
                $r['jabatan'] = $a['jabatan'];
            }

            $rows[] = [
                'surat_tugas_id' => $suratId,
                'anggota_id'     => $r['anggota_id'],
                'urutan'         => ++$urutan,
                'kedudukan'      => $r['kedudukan'],
                'nama'           => $r['nama'],
                'nip'            => $r['nip'],
                'jabatan'        => $r['jabatan'],
            ];
        }

        $db->table('surat_tugas_anggota')->insertBatch($rows);
        $db->transComplete();

        if ($db->transStatus() === false) {
            return $balik->withInput()->with('error', 'Surat tugas gagal disimpan. Coba lagi.');
        }

        return redirect()->to(site_url('berkas/' . $p['id']))
            ->with('sukses', 'Surat tugas ' . $nomor . ' disimpan.');
    }
}