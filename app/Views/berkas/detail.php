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

    <div class="judul-seksi">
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

                    <button class="btn" type="submit" onclick="return confirm('Tandai bagian Anda selesai?');">Bagian Saya Selesai</button>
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
                    <?php $labelAksi = ['batal' => 'Pembatalan', 'alihkan' => 'Pengalihan bagian']; ?>
                    <td><?= esc($labelAksi[$r['aksi']] ?? 'Perubahan data') ?></td>
                    <td><?= nl2br(esc((string) $r['keterangan'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        </div>
    <?php endif; ?>

    <div class="aksi-baris" style="margin-top:24px;">
        <a class="btn abu" href="<?= site_url('tugas') ?>">Kembali</a>
    </div>
<?= $this->endSection() ?>