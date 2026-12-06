<?php

namespace App\Controllers;

use App\Libraries\TemplateBA;

class BeritaAcara extends BaseController
{
    private const PESAN_LAMA = 'Berita acara ini dibuat dengan format lama. Hapus lalu buat ulang dari format yang baru.';

    // Peran pengguna yang sedang login
    private function peran(): string
    {
        $s = session();

        return (string) ($s->get('peran') ?? $s->get('role') ?? 'admin');
    }

    // Bagian form yang boleh diisi peran ini
    // tim   = surat tugas + penandatangan (Back Office)
    // nomor = nomor berita acara (Tim Teknis)
    // hasil = tanggal + hasil pemeriksaan (Tim Teknis)
    private function bagian(): array
    {
        $peran = $this->peran();

        return [
            'tim'   => in_array($peran, ['admin', 'back_office'], true),
            'nomor' => in_array($peran, ['admin', 'tim_teknis'], true),
            'hasil' => in_array($peran, ['admin', 'tim_teknis'], true),
        ];
    }

    public function baru(int $permohonanId)
    {
        $p = $this->cariBerkas($permohonanId);

        if (! $p) {
            return redirect()->to(site_url('permohonan'))->with('error', 'Berkas tidak ditemukan.');
        }

        if (! $this->bagian()['tim']) {
            return redirect()->to(site_url('berkas/' . $p['id']))
                ->with('error', 'Berita acara dibuat dulu oleh Back Office. Setelah itu Tim Teknis mengisi nomor dan hasil pemeriksaan.');
        }

        if (! $this->formatUntuk($p)) {
            return redirect()->to(site_url('berkas/' . $p['id']))
                ->with('error', 'Format berita acara untuk jenis izin ini belum tersedia. Hubungi admin.');
        }

        return $this->tampilForm($p, null);
    }

    public function simpan(int $permohonanId)
    {
        $p = $this->cariBerkas($permohonanId);

        if (! $p) {
            return redirect()->to(site_url('permohonan'))->with('error', 'Berkas tidak ditemukan.');
        }

        if (! $this->bagian()['tim']) {
            return redirect()->to(site_url('berkas/' . $p['id']))
                ->with('error', 'Berita acara dibuat dulu oleh Back Office.');
        }

        if (! $this->formatUntuk($p)) {
            return redirect()->to(site_url('berkas/' . $p['id']))
                ->with('error', 'Format berita acara untuk jenis izin ini belum tersedia. Hubungi admin.');
        }

        return $this->proses($p, null);
    }

    public function ubah(int $id)
    {
        $ba = $this->cariBA($id);
        $p  = $ba ? $this->cariBerkas((int) $ba['permohonan_id']) : null;

        if (! $ba || ! $p) {
            return redirect()->to(site_url('permohonan'))->with('error', 'Berita acara tidak ditemukan.');
        }

        if (trim((string) ($ba['isi'] ?? '')) === '') {
            return redirect()->to(site_url('berkas/' . $p['id']))->with('error', self::PESAN_LAMA);
        }

        return $this->tampilForm($p, $ba);
    }

    public function perbarui(int $id)
    {
        $ba = $this->cariBA($id);
        $p  = $ba ? $this->cariBerkas((int) $ba['permohonan_id']) : null;

        if (! $ba || ! $p) {
            return redirect()->to(site_url('permohonan'))->with('error', 'Berita acara tidak ditemukan.');
        }

        if (trim((string) ($ba['isi'] ?? '')) === '') {
            return redirect()->to(site_url('berkas/' . $p['id']))->with('error', self::PESAN_LAMA);
        }

        return $this->proses($p, $ba);
    }

    public function hapus(int $id)
    {
        $db = db_connect();
        $ba = $this->cariBA($id);

        if (! $ba) {
            return redirect()->to(site_url('permohonan'))->with('error', 'Berita acara tidak ditemukan.');
        }

        $db->transStart();

        if ($db->tableExists('berita_acara_baris')) {
            $db->table('berita_acara_baris')->where('berita_acara_id', $id)->delete();
        }

        $db->table('berita_acara_tim')->where('berita_acara_id', $id)->delete();
        $db->table('berita_acara')->where('id', $id)->delete();
        $db->transComplete();

        return redirect()->to(site_url('berkas/' . $ba['permohonan_id']))
            ->with('sukses', 'Berita acara ' . $ba['nomor'] . ' dihapus.');
    }

    public function cetak(int $id)
    {
        $data = $this->dataCetak($id);

        if (! $data) {
            return redirect()->to(site_url('permohonan'))->with('error', 'Berita acara tidak ditemukan atau memakai format lama.');
        }

        return view('berita_acara/cetak', $data + ['mode' => 'cetak', 'kertas' => $this->kertas()]);
    }

    public function unduh(int $id)
    {
        $data = $this->dataCetak($id);

        if (! $data) {
            return redirect()->to(site_url('permohonan'))->with('error', 'Berita acara tidak ditemukan atau memakai format lama.');
        }

        $html = view('berita_acara/cetak', $data + ['mode' => 'word', 'kertas' => $this->kertas()]);
        $nama = 'Berita-Acara-' . trim(preg_replace('/[^A-Za-z0-9]+/', '-', (string) $data['ba']['nomor']), '-') . '.doc';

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
        $db = db_connect();
        $ba = $this->cariBA($id);
        $p  = $ba ? $this->cariBerkas((int) $ba['permohonan_id']) : null;

        if (! $ba || ! $p || trim((string) ($ba['isi'] ?? '')) === '') {
            return null;
        }

        return [
            'ba'  => $ba,
            'p'   => $p,
            'tim' => $db->table('berita_acara_tim')->where('berita_acara_id', $id)->orderBy('urutan', 'ASC')->get()->getResultArray(),
        ];
    }

    private function cariBerkas(int $id): ?array
    {
        return db_connect()->table('permohonan p')
            ->select('p.*, j.nama AS nama_jenis')
            ->join('jenis_izin j', 'j.id = p.jenis_izin_id', 'left')
            ->where('p.id', $id)
            ->get()->getRowArray() ?: null;
    }

    private function cariBA(int $id): ?array
    {
        return db_connect()->table('berita_acara')->where('id', $id)->get()->getRowArray() ?: null;
    }

    // Format jenis izin berkas ini (hanya bila isinya sudah ada)
    private function formatUntuk(array $p): ?array
    {
        $f = db_connect()->table('format_ba')->where('jenis_izin_id', $p['jenis_izin_id'])->get()->getRowArray();

        return ($f && trim((string) ($f['isi'] ?? '')) !== '') ? $f : null;
    }

    // Nomor otomatis dari template format: {urut} = nomor terbesar + 1, {tahun} = tahun ini
    private function nomorBerikut(array $format, int $tahun): string
    {
        $tpl = trim((string) ($format['template_nomor'] ?? '')) ?: 'B/500.16.7.2/BA/{urut}/PTSP/{tahun}';
        $tpl = str_replace('{tahun}', (string) $tahun, $tpl);

        if (strpos($tpl, '{urut}') === false) {
            return $tpl;
        }

        $pola = '#^' . str_replace('\{urut\}', '(\d+)', preg_quote($tpl, '#')) . '$#';
        $maks = 0;

        $baris = db_connect()->table('berita_acara')->select('nomor')->where('format_id', $format['id'])->get()->getResultArray();

        foreach ($baris as $b) {
            if (preg_match($pola, trim((string) $b['nomor']), $m)) {
                $maks = max($maks, (int) $m[1]);
            }
        }

        return str_replace('{urut}', $maks > 0 ? (string) ($maks + 1) : 'xxx', $tpl);
    }

    // Nomor sementara (memuat "xxx") untuk berita acara yang dibuat Back Office; Tim Teknis menggantinya
    private function nomorSementara(array $format, array $p): string
    {
        $tpl = trim((string) ($format['template_nomor'] ?? '')) ?: 'B/500.16.7.2/BA/{urut}/PTSP/{tahun}';
        $tpl = str_replace('{tahun}', date('Y'), $tpl);
        $sem = 'xxx-' . $p['id'];

        return strpos($tpl, '{urut}') !== false ? str_replace('{urut}', $sem, $tpl) : $tpl . ' ' . $sem;
    }

    private function tampilForm(array $p, ?array $ba)
    {
        $db     = db_connect();
        $surats = $db->table('surat_tugas')->select('id, nomor')
            ->where('permohonan_id', $p['id'])->orderBy('id', 'DESC')->get()->getResultArray();

        if ($ba) {
            $nilai  = $ba;
            $isi    = (string) $ba['isi'];
            $simpan = json_decode((string) ($ba['isian'] ?? ''), true) ?: [];
        } else {
            $format   = $this->formatUntuk($p);
            $terakhir = $db->table('berita_acara')->orderBy('id', 'DESC')->limit(1)->get()->getRowArray()
                ?: $db->table('surat_tugas')->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();

            $isi    = (string) $format['isi'];
            $simpan = [];
            $nilai  = [
                'nomor'                 => $this->nomorBerikut($format, (int) date('Y')),
                'tanggal'               => '',
                'surat_tugas_id'        => $surats ? (int) $surats[0]['id'] : 0,
                'penandatangan_nama'    => $terakhir['penandatangan_nama'] ?? '',
                'penandatangan_pangkat' => $terakhir['penandatangan_pangkat'] ?? '',
                'penandatangan_nip'     => $terakhir['penandatangan_nip'] ?? '',
            ];
        }

        $bidang = TemplateBA::bidang($isi);

        foreach ($bidang as &$b) {
            $b['nilai'] = (string) ($simpan[$b['label']] ?? '');
        }
        unset($b);

        return view('berita_acara/form', [
            'p'      => $p,
            'ba'     => $ba,
            'nilai'  => $nilai,
            'bidang' => $bidang,
            'surats' => $surats,
            'bagian' => $this->bagian(),
        ]);
    }

    private function proses(array $p, ?array $ba)
    {
        $db     = db_connect();
        $req    = $this->request;
        $bagian = $this->bagian();

        $balik = $ba === null
            ? redirect()->to(site_url('berkas/' . $p['id'] . '/berita-acara/baru'))
            : redirect()->to(site_url('berita-acara/' . $ba['id'] . '/ubah'));

        $format = $ba ? null : $this->formatUntuk($p);
        $isi    = $ba ? (string) $ba['isi'] : (string) $format['isi'];

        $aturan = [];

        if ($bagian['tim']) {
            $aturan['penandatangan_nama']    = ['label' => 'Nama penandatangan', 'rules' => 'required|max_length[150]'];
            $aturan['penandatangan_pangkat'] = ['label' => 'Pangkat penandatangan', 'rules' => 'permit_empty|max_length[100]'];
            $aturan['penandatangan_nip']     = ['label' => 'NIP penandatangan', 'rules' => 'permit_empty|max_length[30]'];
        }

        if ($bagian['nomor']) {
            $aturan['nomor'] = ['label' => 'Nomor berita acara', 'rules' => 'required|max_length[100]'];
        }

        if ($bagian['hasil']) {
            $aturan['tanggal'] = ['label' => 'Tanggal pemeriksaan', 'rules' => 'permit_empty|valid_date[Y-m-d]'];
        }

        $galat = [];

        if ($aturan && ! $this->validate($aturan)) {
            $galat = array_values($this->validator->getErrors());
        }

        // Nomor: diisi Tim Teknis; berita acara baru dari Back Office memakai nomor sementara
        $nomor = $ba ? (string) $ba['nomor'] : $this->nomorSementara($format, $p);

        if ($bagian['nomor']) {
            $nomor = trim((string) $req->getPost('nomor'));

            if ($nomor !== '') {
                if (stripos($nomor, 'xxx') !== false) {
                    $galat[] = 'Nomor berita acara masih berisi "xxx". Ganti dengan nomor urut yang sebenarnya.';
                }

                $q = $db->table('berita_acara')->where('nomor', $nomor);

                if ($ba) {
                    $q->where('id !=', $ba['id']);
                }

                if ($q->countAllResults() > 0) {
                    $galat[] = 'Nomor berita acara ' . $nomor . ' sudah dipakai berita acara lain.';
                }
            }
        }

        $suratId = 0;

        if ($bagian['tim']) {
            $suratId = (int) $req->getPost('surat_tugas_id');

            if ($suratId > 0 && $db->table('surat_tugas')->where('id', $suratId)->where('permohonan_id', $p['id'])->countAllResults() === 0) {
                $galat[] = 'Surat tugas yang dipilih bukan milik berkas ini.';
            }
        }

        // Isian hasil pemeriksaan: disimpan per label
        $isian = [];

        if ($bagian['hasil']) {
            $post = (array) $req->getPost('isian');

            foreach (TemplateBA::bidang($isi) as $i => $b) {
                $n = trim((string) ($post[$i] ?? ''));

                if ($n === '') {
                    continue;
                }

                if ($b['opsi'] && ! in_array($n, $b['opsi'], true)) {
                    $galat[] = 'Pilihan pada "' . $b['label'] . '" tidak valid.';
                    continue;
                }

                $isian[$b['label']] = mb_substr($n, 0, 500);
            }
        }

        if ($galat) {
            return $balik->withInput()->with('error', implode(' ', array_unique($galat)));
        }

        $data = [
            'permohonan_id' => (int) $p['id'],
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        if ($bagian['tim']) {
            $data['surat_tugas_id']        = $suratId > 0 ? $suratId : null;
            $data['penandatangan_nama']    = trim((string) $req->getPost('penandatangan_nama'));
            $data['penandatangan_pangkat'] = trim((string) $req->getPost('penandatangan_pangkat')) ?: null;
            $data['penandatangan_nip']     = trim((string) $req->getPost('penandatangan_nip')) ?: null;
        }

        if ($bagian['nomor']) {
            $data['nomor'] = $nomor;
        }

        if ($bagian['hasil']) {
            $tanggal         = (string) $req->getPost('tanggal');
            $data['tanggal'] = $tanggal !== '' ? $tanggal : null;
            $data['isian']   = $isian ? json_encode($isian, JSON_UNESCAPED_UNICODE) : null;
        }

        $db->transStart();

        if ($ba === null) {
            $data['nomor']        = $nomor;
            $data['judul']        = (string) $format['judul'];
            $data['format_id']    = (int) $format['id'];
            $data['isi']          = $isi;
            $data['blok_tanggal'] = $format['blok_tanggal'];
            $data['tampil_nip']   = (int) $format['tampil_nip'];
            $data['dibuat_oleh']  = (int) session()->get('user_id') ?: null;
            $data['created_at']   = date('Y-m-d H:i:s');
            $db->table('berita_acara')->insert($data);
            $baId = (int) $db->insertID();

            if ($suratId > 0) {
                $this->salinTim($baId, $suratId);
            }
        } else {
            $baId = (int) $ba['id'];
            $db->table('berita_acara')->where('id', $baId)->update($data);

            if ($bagian['tim'] && (int) ($ba['surat_tugas_id'] ?? 0) !== $suratId) {
                $db->table('berita_acara_tim')->where('berita_acara_id', $baId)->delete();

                if ($suratId > 0) {
                    $this->salinTim($baId, $suratId);
                }
            }
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return $balik->withInput()->with('error', 'Berita acara gagal disimpan. Coba lagi.');
        }

        return redirect()->to(site_url('berkas/' . $p['id']))
            ->with('sukses', 'Berita acara ' . $nomor . ' disimpan.');
    }

    // Salin tim dari surat tugas ke berita acara (snapshot)
    private function salinTim(int $baId, int $suratId): void
    {
        $db   = db_connect();
        $rows = $db->table('surat_tugas_anggota')->where('surat_tugas_id', $suratId)
            ->orderBy('urutan', 'ASC')->get()->getResultArray();

        $batch = [];

        foreach ($rows as $n => $a) {
            $batch[] = [
                'berita_acara_id' => $baId,
                'urutan'          => $n + 1,
                'kedudukan'       => $a['kedudukan'],
                'nama'            => $a['nama'],
                'nip'             => $a['nip'],
                'jabatan'         => $a['jabatan'],
            ];
        }

        if ($batch) {
            $db->table('berita_acara_tim')->insertBatch($batch);
        }
    }
}