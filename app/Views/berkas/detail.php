<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
    <div class="judul-baris">
        <h2>Berkas <?= esc($p['nomor_register']) ?></h2>
    </div>

    <div class="panel">
        <table class="info">
            <tr><td>Jenis izin</td><td><?= esc($p['nama_jenis']) ?><?= $p['jenis_proses'] === 'pencabutan' ? ' (Pencabutan)' : '' ?></td></tr>
            <?php if (! empty($p['nama_kategori'])): ?>
                <tr><td>Kategori register</td><td><?= esc($p['nama_kategori']) ?></td></tr>
            <?php endif; ?>
            <tr><td>Tanggal terima</td><td><?= esc(date('d-m-Y', strtotime($p['tanggal_terima']))) ?></td></tr>
            <?php foreach ($isian as $i): ?>
                <tr><td><?= esc($i['label']) ?></td><td><?= nl2br(esc($i['teks'])) ?></td></tr>
            <?php endforeach; ?>
            <tr>
                <td>Status</td>
                <td>
                    <?php if ($p['status'] === 'selesai'): ?>
                        <span class="badge hijau">Selesai</span>
                    <?php elseif ($p['status'] === 'dibatalkan'): ?>
                        <span class="badge merah">Dibatalkan</span>
                    <?php else: ?>
                        <span class="badge kuning">Diproses</span>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
    </div>

    <div class="judul-seksi" id="kartu-kendali">
    <h3>Kartu Kendali</h3>
        <a class="btn kecil abu" href="<?= site_url('berkas/' . $p['id'] . '/cetak') ?>" target="_blank">Cetak Kartu Kendali</a>
    </div>

    <div class="tabel-geser">
    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kegiatan</th>
                <th>Dibuka</th>
                <th>Pemroses</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($langkah as $l): ?>
            <?php $aktif = ($l['status'] === 'berjalan'); ?>
            <tr class="<?= $aktif ? 'baris-aktif' : '' ?>">
                <td><?= esc($l['urutan']) ?></td>
                <td>
                    <?= esc($l['kegiatan']) ?>
                    <?= $aktif ? ' <span class="badge kuning">sedang berjalan</span>' : '' ?>
                    <?= $l['status'] === 'dibatalkan' ? ' <span class="badge merah">dibatalkan</span>' : '' ?>
                </td>
                <td><?= esc(date('d-m-Y H:i', strtotime($l['dibuka_pada']))) ?></td>
                <td>
                    <?php foreach ($l['penugasan'] as $t): ?>
                        <div class="pemroses">
                            <strong><?= esc($t['nama_pengguna']) ?></strong>
                            <?php if ($t['status'] === 'selesai'): ?>
                                &mdash; selesai <?= esc(date('d-m-Y H:i', strtotime($t['selesai_pada']))) ?>
                            <?php else: ?>
                                &mdash; <span class="badge kuning">menunggu</span>
                            <?php endif; ?>
                            <?php if (! empty($t['catatan'])): ?>
                                <br><small>Catatan: <?= esc($t['catatan']) ?></small>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>

    <?php
    $peranDok = (string) session()->get('peran');
    $bolehDok = in_array($peranDok, ['back_office', 'tim_teknis', 'admin'], true);

    if ($bolehDok):
        $dbDok       = db_connect();
        $kelolaST    = in_array($peranDok, ['back_office', 'admin'], true);   // buat/ubah/hapus surat tugas, buat berita acara
        $isiBA       = in_array($peranDok, ['tim_teknis', 'admin'], true);    // isi nomor dan hasil pemeriksaan
        $daftarSurat = $dbDok->table('surat_tugas')->where('permohonan_id', $p['id'])->orderBy('id', 'DESC')->get()->getResultArray();
        $daftarBA    = $dbDok->table('berita_acara')->where('permohonan_id', $p['id'])->orderBy('id', 'DESC')->get()->getResultArray();
        $adaFormatBA = $dbDok->table('format_ba')->where('jenis_izin_id', $p['jenis_izin_id'])->countAllResults() > 0;
    ?>
        <div class="panel" style="margin-top:24px;">
            <h3>Surat Tugas</h3>

            <?php if (empty($daftarSurat)): ?>
                <p style="color:#8d7767;margin:0 0 10px;">
                    <?= $kelolaST ? 'Belum ada surat tugas untuk berkas ini.' : 'Menunggu Back Office membuat surat tugas.' ?>
                </p>
            <?php else: ?>
                <div class="tabel-geser">
                <table>
                    <thead>
                        <tr><th>Nomor</th><th>Tanggal</th><th>Tujuan</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($daftarSurat as $st): ?>
                        <tr>
                            <td><strong><?= esc($st['nomor']) ?></strong></td>
                            <td><?= esc(date('d-m-Y', strtotime($st['tanggal_ditetapkan']))) ?></td>
                            <td><?= esc($st['tempat_tujuan']) ?></td>
                            <td class="kolom-aksi">
                                <div class="st-aksi-tabel">
                                    <a class="btn kecil" href="<?= site_url('surat-tugas/' . $st['id'] . '/cetak') ?>" target="_blank">Cetak</a>
                                    <a class="btn kecil abu" href="<?= site_url('surat-tugas/' . $st['id'] . '/unduh') ?>">Unduh Word</a>
                                    <?php if ($kelolaST): ?>
                                        <a class="btn kecil abu" href="<?= site_url('surat-tugas/' . $st['id'] . '/ubah') ?>">Ubah</a>
                                        <form action="<?= site_url('surat-tugas/' . $st['id'] . '/hapus') ?>" method="post"
                                              data-konfirmasi="<?= esc('Hapus surat tugas ' . $st['nomor'] . '?') ?>">
                                            <?= csrf_field() ?>
                                            <button class="btn kecil merah" type="submit">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            <?php endif; ?>

            <?php if ($kelolaST): ?>
                <p style="margin-top:14px;">
                    <a class="btn" href="<?= site_url('berkas/' . $p['id'] . '/surat-tugas/baru') ?>">+ Buat Surat Tugas</a>
                </p>
            <?php endif; ?>
        </div>

        <div class="panel">
            <h3>Berita Acara</h3>

            <?php if ($daftarBA): ?>
                <div class="tabel-geser">
                    <table class="tabel-pegawai">
                        <thead>
                            <tr><th>Nomor</th><th>Tanggal</th><th class="kolom-aksi">Aksi</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($daftarBA as $b): ?>
                            <tr>
                                <td><?= esc($b['nomor']) ?></td>
                                <td><?= $b['tanggal'] ? esc(date('d-m-Y', strtotime($b['tanggal']))) : '-' ?></td>
                                <td class="kolom-aksi">
                                    <div class="st-aksi-tabel">
                                        <a class="btn kecil" href="<?= site_url('berita-acara/' . $b['id'] . '/cetak') ?>" target="_blank">Cetak</a>
                                        <a class="btn kecil abu" href="<?= site_url('berita-acara/' . $b['id'] . '/unduh') ?>">Unduh Word</a>
                                        <a class="btn kecil" href="<?= site_url('berita-acara/' . $b['id'] . '/ubah') ?>"><?= $isiBA ? 'Isi Nomor &amp; Hasil Pemeriksaan' : 'Ubah' ?></a>
                                        <?php if ($kelolaST): ?>
                                            <form action="<?= site_url('berita-acara/' . $b['id'] . '/hapus') ?>" method="post"
                                                data-konfirmasi="Hapus berita acara <?= esc($b['nomor'], 'attr') ?>?">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn kecil merah">Hapus</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p style="color:#8d7767;margin:0 0 10px;">
                    <?= $kelolaST ? 'Belum ada berita acara untuk berkas ini.' : 'Menunggu Back Office menyiapkan berita acara.' ?>
                </p>
            <?php endif; ?>

            <?php if ($kelolaST && $adaFormatBA): ?>
                <p><a class="btn kecil" href="<?= site_url('berkas/' . $p['id'] . '/berita-acara/baru') ?>">+ Buat Berita Acara</a></p>
            <?php elseif (! $adaFormatBA): ?>
                <p style="color:#8d7767;margin:0;">Format berita acara untuk jenis izin ini belum tersedia.</p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (! in_array((string) session()->get('peran'), ['back_office', 'tim_teknis', 'admin'], true)): ?>
        <?php
        $dbKel = db_connect();
        $jmlST = $dbKel->table('surat_tugas')->where('permohonan_id', $p['id'])->countAllResults();
        $jmlBA = $dbKel->table('berita_acara')->where('permohonan_id', $p['id'])->countAllResults();
        ?>
        <div class="panel">
            <h3>Kelengkapan Pemeriksaan</h3>
            <div class="chip-baris">
                <span class="chip">
                    <small>Surat Tugas</small>
                    <strong><?= $jmlST > 0 ? 'Sudah dibuat (' . $jmlST . ')' : 'Belum dibuat' ?></strong>
                </span>
                <span class="chip">
                    <small>Berita Acara</small>
                    <strong><?= $jmlBA > 0 ? 'Sudah dibuat (' . $jmlBA . ')' : 'Belum dibuat' ?></strong>
                </span>
            </div>
        </div>
    <?php endif; ?>

    <?php if (in_array(session()->get('peran'), ['kepala_dinas', 'admin'], true) && $berjalan && $berjalan['kegiatan'] === 'Validasi' && $anggota && $p['status'] === 'proses'): ?>
        <div style="background:#fff;border:1px solid #e6dccd;border-radius:12px;padding:18px;margin-bottom:18px;">
            <h3 style="margin:0 0 6px;font-size:16px;">Validasi Berkas</h3>
            <p style="margin:0 0 12px;color:#7a6f62;font-size:13px;">
                Periksa berkas, surat tugas, dan berita acara. Pilih <b>Sesuai</b> bila sudah benar,
                atau <b>Kembalikan</b> bila perlu diperbaiki (catatan koreksi wajib diisi).
            </p>

            <form method="post" action="<?= base_url('index.php/berkas/' . $p['id'] . '/validasi') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="langkah_id" value="<?= (int) $berjalan['id'] ?>">

                <label style="display:block;font-size:13px;margin-bottom:6px;">Catatan / koreksi Kepala Dinas</label>
                <textarea name="catatan" rows="3" style="width:100%;padding:10px;border:1px solid #e0d5c4;border-radius:8px;font-family:inherit;"></textarea>

                <div style="display:flex;gap:10px;margin-top:12px;flex-wrap:wrap;">
                    <button type="submit" name="hasil" value="sesuai"
                            style="background:#7fa88a;color:#fff;border:0;border-radius:8px;padding:10px 16px;cursor:pointer;">
                        Sesuai, tandai selesai
                    </button>
                    <button type="submit" name="hasil" value="kembali"
                            style="background:#fff;color:#a4543f;border:1px solid #a4543f;border-radius:8px;padding:10px 16px;cursor:pointer;">
                        Tidak sesuai, kembalikan
                    </button>
                </div>
            </form>
        </div>
    <?php endif; ?>
    
    <?php if ($berjalan && $p['status'] === 'proses' && $anggota): ?>
        <div class="panel" style="margin-top:24px;">
            <h3>Tindakan</h3>

            <?php if ($bagianSaya && $bagianSaya['status'] === 'menunggu'): ?>
                <form action="<?= site_url('berkas/' . $p['id'] . '/bagian') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="langkah_id" value="<?= esc($berjalan['id']) ?>">

                    <div class="form-baris">
                        <label for="catatan">Catatan bagian saya (boleh dikosongkan)</label>
                        <textarea name="catatan" id="catatan" rows="3"></textarea>
                    </div>

                    <?php if (! empty($syaratBagian)): ?>
                        <p style="color:#a8785a;margin:0 0 10px;font-size:13px;"><?= esc($syaratBagian) ?></p>
                    <?php endif; ?>

                    <button class="btn" type="submit"
                            <?= ! empty($syaratBagian) ? 'disabled style="opacity:.5;cursor:not-allowed;"' : '' ?>
                            onclick="return confirm('Tandai bagian Anda selesai?');">Bagian Saya Selesai</button>
                </form>
            <?php else: ?>
                <p>Bagian Anda sudah selesai.</p>
            <?php endif; ?>

            <?php if (! empty($menungguLain)): ?>
                <p>Menunggu penerima lain menyelesaikan bagiannya: <strong><?= esc(implode(', ', $menungguLain)) ?></strong>.</p>
            <?php endif; ?>

            <?php if ($semuaSelesai): ?>
                <h4 class="sub-judul">Teruskan berkas</h4>
                <form action="<?= site_url('berkas/' . $p['id'] . '/teruskan') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="langkah_id" value="<?= esc($berjalan['id']) ?>">

                    <?= view('partials/pilih_kegiatan', [
                        'kegiatan'        => $kegiatan,
                        'defaultKegiatan' => $defaultKegiatan,
                    ]) ?>

                    <?= view('partials/pemilih_penerima', [
                        'pegawaiPerPeran' => $pegawaiPerPeran,
                        'defaultPeran'    => $defaultPeran,
                        'terpilih'        => [],
                    ]) ?>

                    <button class="btn" type="submit" onclick="return confirm('Teruskan berkas ke langkah berikutnya?');">Teruskan</button>
                </form>

                <form action="<?= site_url('berkas/' . $p['id'] . '/selesai') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="langkah_id" value="<?= esc($berjalan['id']) ?>">
                    <button class="btn abu" type="submit" onclick="return confirm('Tandai seluruh berkas ini selesai?');">Tandai Berkas Selesai</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if (! empty($bisaAlihkan)): ?>
        <div class="panel">
            <h3>Alihkan bagian</h3>
            <p>Pindahkan bagian yang belum selesai ke pegawai lain, misalnya kalau yang ditugaskan berhalangan.</p>

            <form action="<?= site_url('berkas/' . $p['id'] . '/alihkan') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="langkah_id" value="<?= esc($berjalan['id']) ?>">

                <div class="form-baris">
                    <label for="penugasan_id">Bagian yang dialihkan</label>
                    <select name="penugasan_id" id="penugasan_id" required>
                        <?php foreach ($bisaAlihkan as $t): ?>
                            <option value="<?= esc($t['id']) ?>"><?= esc($t['nama_pengguna']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-baris">
                    <label for="pengganti_id">Dialihkan ke</label>
                    <select name="pengganti_id" id="pengganti_id" required>
                        <option value="">- Pilih pegawai -</option>
                        <?php foreach ($pegawaiPerPeran as $kode => $data): ?>
                            <?php if (empty($data['pegawai'])) { continue; } ?>
                            <optgroup label="<?= esc($data['label']) ?>">
                                <?php foreach ($data['pegawai'] as $x): ?>
                                    <option value="<?= esc($x['id']) ?>"><?= esc($x['nama']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-baris">
                    <label for="alasan_alih">Alasan pengalihan</label>
                    <textarea name="alasan" id="alasan_alih" rows="2" required></textarea>
                </div>

                <button class="btn abu" type="submit" onclick="return confirm('Alihkan bagian ini?');">Alihkan</button>
            </form>
        </div>
    <?php endif; ?>

    <?php if ($bisaKelola): ?>
        <div class="panel">
            <h3>Kelola berkas (Front Office)</h3>
            <p><a class="btn" href="<?= site_url('permohonan/ubah/' . $p['id']) ?>">Ubah Data Register</a></p>

            <?php if ($bisaBatal): ?>
                <h4 class="sub-judul">Batalkan berkas</h4>
                <form action="<?= site_url('permohonan/batal/' . $p['id']) ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="form-baris">
                        <label for="alasan">Alasan pembatalan</label>
                        <textarea name="alasan" id="alasan" rows="2" required></textarea>
                    </div>
                    <button class="btn merah" type="submit"
                            onclick="return confirm('Batalkan berkas ini? Berkas tidak akan tampil di rekap.');">Batalkan Berkas</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    
    <?php if (! empty($perubahan)): ?>
        <h3>Riwayat perubahan</h3>
        <div class="tabel-geser">
        <table>
            <thead>
                <tr><th>Waktu</th><th>Oleh</th><th>Aksi</th><th>Keterangan</th></tr>
            </thead>
            <tbody>
            <?php foreach ($perubahan as $r): ?>
                <tr>
                    <td><?= esc(date('d-m-Y H:i', strtotime($r['created_at']))) ?></td>
                    <td><?= esc($r['nama_pengguna'] ?? '-') ?></td>
                    <?php $labelAksi = ['batal' => 'Pembatalan', 'alihkan' => 'Pengalihan bagian', 'koreksi' => 'Koreksi Admin']; ?>
                    <td><?= esc($labelAksi[$r['aksi']] ?? 'Perubahan data') ?></td>
                    <td><?= nl2br(esc((string) $r['keterangan'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>

    <div class="aksi-baris" style="margin-top:24px;">
        <a class="btn abu" href="<?= site_url('tugas') . (service('request')->getGet('peran') ? '?peran=' . urlencode((string) service('request')->getGet('peran')) : '') ?>">Kembali</a>
    </div>
<?= $this->endSection() ?>