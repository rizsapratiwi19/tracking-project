<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$dataKolom = array_map(static fn ($k) => [
    'id'    => (int) $k['id'],
    'label' => (string) $k['label'],
    'tipe'  => (string) $k['tipe'],
    'wajib' => (int) ($k['wajib'] ?? 0),
    'aktif' => (int) ($k['aktif'] ?? 1),
], $kolom);
?>

<div class="ed-kepala">
    <div>
        <h2 class="ed-judul">Editor Kolom: <?= esc($kategori['nama']) ?></h2>
        <p class="ed-sub">
            Klik nama kolom untuk mengganti, tombol <b>+</b> di ujung kanan untuk menambah kolom,
            dan <b>&#8942;</b> pada tiap kolom untuk geser, nonaktifkan, atau hapus. Semua tersimpan otomatis.
        </p>
    </div>
    <div class="ed-info" id="ed-info"></div>
</div>

<div class="ed-lembar">
    <table class="ed-tabel" id="ed-tabel"></table>
</div>

<p class="ed-catatan">
    Kolom jenis <b>Pilihan</b>, isian standar, aturan wajib, dan siapa pengisinya diatur lewat
    <b>Atur detail</b> di menu &#8942; pada kolom yang bersangkutan.
</p>

<p>
    <a class="btn" href="<?= esc(site_url('admin/format-register') . '?jenis=' . $kategori['jenis_izin_id'] . '&proses=' . $kategori['jenis_proses']) ?>">Kembali</a>
</p>

<div class="ed-status" id="ed-status"></div>

<script>
(function () {
    var KATEGORI = <?= (int) $kategori['id'] ?>;
    var URL_AJAX = {
        tambah: <?= json_encode(site_url('admin/format-register/ajax/tambah')) ?>,
        nama:   <?= json_encode(site_url('admin/format-register/ajax/nama')) ?>,
        geser:  <?= json_encode(site_url('admin/format-register/ajax/geser')) ?>,
        aktif:  <?= json_encode(site_url('admin/format-register/ajax/aktif')) ?>,
        hapus:  <?= json_encode(site_url('admin/format-register/ajax/hapus')) ?>
    };
    var URL_DETAIL = <?= json_encode(site_url('admin/format-register/kolom/ubah') . '/') ?>;
    var CSRF = { n: <?= json_encode(csrf_token()) ?>, v: <?= json_encode(csrf_hash()) ?> };
    var TIPE = {
        teks: 'Teks', teks_panjang: 'Teks panjang', angka: 'Angka',
        tanggal: 'Tanggal', nomor_tanggal: 'Nomor & tanggal', pilihan: 'Pilihan'
    };

    var kolom = <?= json_encode($dataKolom, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;

    var tabel = document.getElementById('ed-tabel');
    var info = document.getElementById('ed-info');
    var status = document.getElementById('ed-status');
    var lembar = document.querySelector('.ed-lembar');

    var menuId = null, editId = null, hapusMinta = null, tambahBuka = false, tipeBaru = 'teks';
    var timerHapus = null, timerStatus = null;

    function esc(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function kabar(pesan, ok) {
        status.textContent = pesan;
        status.className = 'ed-status tampil ' + (ok ? 'ok' : 'gagal');
        clearTimeout(timerStatus);
        timerStatus = setTimeout(function () { status.className = 'ed-status'; }, 2600);
    }

    function kirim(url, data) {
        var f = new FormData();
        f.append(CSRF.n, CSRF.v);
        Object.keys(data).forEach(function (k) { f.append(k, data[k]); });
        return fetch(url, { method: 'POST', body: f, headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .catch(function () { return { ok: false, pesan: 'Koneksi gagal, coba lagi.' }; });
    }

    function cari(id) {
        for (var i = 0; i < kolom.length; i++) { if (kolom[i].id === id) return i; }
        return -1;
    }

    function render() {
        var aktifN = kolom.filter(function (k) { return k.aktif; }).length;
        info.textContent = kolom.length + ' kolom (' + aktifN + ' aktif)';

        var h = '<thead><tr><th class="ed-no">No</th>';

        kolom.forEach(function (k, i) {
            h += '<th class="ed-th' + (k.aktif ? '' : ' off') + '" data-id="' + k.id + '">';
            h += '<div class="ed-th-isi">';

            if (editId === k.id) {
                h += '<input class="ed-input-nama" maxlength="100" value="' + esc(k.label) + '">';
            } else {
                h += '<span class="ed-nama" data-aksi="ubah-nama" title="Klik untuk ganti nama">'
                   + esc(k.label) + (k.wajib ? '<b class="ed-wajib">*</b>' : '') + '</span>';
            }

            h += '<button type="button" class="ed-menu-btn" data-aksi="menu" aria-label="Menu kolom">&#8942;</button></div>';
            h += '<div class="ed-tipe">' + (TIPE[k.tipe] || esc(k.tipe)) + (k.aktif ? '' : ' &middot; nonaktif') + '</div>';

            if (menuId === k.id) {
                h += '<div class="ed-menu">'
                   + '<button type="button" data-aksi="kiri"' + (i === 0 ? ' disabled' : '') + '>&larr; Geser ke kiri</button>'
                   + '<button type="button" data-aksi="kanan"' + (i === kolom.length - 1 ? ' disabled' : '') + '>Geser ke kanan &rarr;</button>'
                   + '<button type="button" data-aksi="aktif">' + (k.aktif ? 'Nonaktifkan' : 'Aktifkan') + '</button>'
                   + '<a href="' + URL_DETAIL + k.id + '">Atur detail&hellip;</a>'
                   + '<button type="button" class="bahaya" data-aksi="hapus">'
                   + (hapusMinta === k.id ? 'Klik lagi untuk menghapus' : 'Hapus kolom') + '</button>'
                   + '</div>';
            }

            h += '</th>';
        });

        h += '<th class="ed-plus">';
        if (tambahBuka) {
            h += '<div class="ed-tambah">'
               + '<input class="ed-input-baru" maxlength="100" placeholder="Nama kolom baru">'
               + '<select class="ed-pilih-tipe">';
            ['teks', 'teks_panjang', 'angka', 'tanggal', 'nomor_tanggal'].forEach(function (t) {
                h += '<option value="' + t + '"' + (tipeBaru === t ? ' selected' : '') + '>' + TIPE[t] + '</option>';
            });
            h += '</select>'
               + '<div class="ed-tambah-aksi">'
               + '<button type="button" class="ed-btn-ok" data-aksi="tambah-simpan">Tambah</button>'
               + '<button type="button" class="ed-btn-batal" data-aksi="tambah-batal">Batal</button>'
               + '</div></div>';
        } else {
            h += '<button type="button" class="ed-plus-btn" data-aksi="tambah-buka" title="Tambah kolom">+</button>';
        }
        h += '</th></tr></thead><tbody>';

        if (!kolom.length) {
            h += '<tr><td class="ed-kosong" colspan="2">Belum ada kolom. Klik tombol + di kanan untuk menambah.</td></tr>';
        } else {
            for (var r = 1; r <= 3; r++) {
                h += '<tr><td class="ed-no">' + r + '</td>';
                kolom.forEach(function (k) { h += '<td class="ed-sel' + (k.aktif ? '' : ' off') + '"></td>'; });
                h += '<td class="ed-sel-akhir"></td></tr>';
            }
        }

        tabel.innerHTML = h + '</tbody>';
        lembar.classList.toggle('ada-menu', menuId !== null);

        var fokus = null;
        if (editId !== null) { fokus = tabel.querySelector('.ed-input-nama'); if (fokus) fokus.select(); }
        else if (tambahBuka) { fokus = tabel.querySelector('.ed-input-baru'); if (fokus) fokus.focus(); }
    }

    function simpanNama() {
        if (editId === null) return;
        var id = editId, i = cari(id);
        var input = tabel.querySelector('.ed-input-nama');
        var nilai = input ? input.value.trim() : '';
        editId = null;

        if (i < 0 || nilai === '' || nilai === kolom[i].label) { render(); return; }

        kirim(URL_AJAX.nama, { id: id, label: nilai }).then(function (r) {
            if (r.ok) { kolom[i].label = r.data.label; }
            kabar(r.pesan, r.ok);
            render();
        });
    }

    function tambahKolom() {
        var input = tabel.querySelector('.ed-input-baru');
        var pilih = tabel.querySelector('.ed-pilih-tipe');
        var nama = input ? input.value.trim() : '';
        tipeBaru = pilih ? pilih.value : 'teks';

        if (nama === '') { kabar('Nama kolom wajib diisi.', false); if (input) input.focus(); return; }

        kirim(URL_AJAX.tambah, { kategori_id: KATEGORI, label: nama, tipe: tipeBaru }).then(function (r) {
            if (r.ok) {
                kolom.push({ id: r.data.id, label: r.data.label, tipe: r.data.tipe, wajib: 0, aktif: 1 });
            }
            kabar(r.pesan, r.ok);
            render();
        });
    }

    tabel.addEventListener('click', function (e) {
        var el = e.target.closest('[data-aksi]');
        if (!el) return;

        var aksi = el.getAttribute('data-aksi');
        var th = el.closest('th.ed-th');
        var id = th ? parseInt(th.getAttribute('data-id'), 10) : null;
        var i = id !== null ? cari(id) : -1;

        if (aksi === 'menu') { menuId = (menuId === id) ? null : id; hapusMinta = null; render(); return; }
        if (aksi === 'ubah-nama') { editId = id; menuId = null; render(); return; }
        if (aksi === 'tambah-buka') { tambahBuka = true; menuId = null; render(); return; }
        if (aksi === 'tambah-batal') { tambahBuka = false; render(); return; }
        if (aksi === 'tambah-simpan') { tambahKolom(); return; }
        if (i < 0) return;

        if (aksi === 'kiri' || aksi === 'kanan') {
            var j = aksi === 'kiri' ? i - 1 : i + 1;
            if (j < 0 || j >= kolom.length) return;
            kirim(URL_AJAX.geser, { id: id, arah: aksi }).then(function (r) {
                if (r.ok) { var t = kolom[i]; kolom[i] = kolom[j]; kolom[j] = t; }
                else { kabar(r.pesan, false); }
                render();
            });
            return;
        }

        if (aksi === 'aktif') {
            kirim(URL_AJAX.aktif, { id: id }).then(function (r) {
                if (r.ok) { kolom[i].aktif = r.data.aktif; menuId = null; }
                kabar(r.pesan, r.ok);
                render();
            });
            return;
        }

        if (aksi === 'hapus') {
            if (hapusMinta !== id) {
                hapusMinta = id;
                clearTimeout(timerHapus);
                timerHapus = setTimeout(function () { hapusMinta = null; render(); }, 4000);
                render();
                return;
            }
            hapusMinta = null;
            kirim(URL_AJAX.hapus, { id: id }).then(function (r) {
                if (r.ok) { kolom.splice(i, 1); menuId = null; }
                kabar(r.pesan, r.ok);
                render();
            });
        }
    });

    tabel.addEventListener('keydown', function (e) {
        if (e.target.classList.contains('ed-input-nama')) {
            if (e.key === 'Enter') { e.preventDefault(); simpanNama(); }
            if (e.key === 'Escape') { editId = null; render(); }
        }
        if (e.target.classList.contains('ed-input-baru')) {
            if (e.key === 'Enter') { e.preventDefault(); tambahKolom(); }
            if (e.key === 'Escape') { tambahBuka = false; render(); }
        }
    });

    tabel.addEventListener('focusout', function (e) {
        if (e.target.classList.contains('ed-input-nama')) { simpanNama(); }
    });

    tabel.addEventListener('change', function (e) {
        if (e.target.classList.contains('ed-pilih-tipe')) { tipeBaru = e.target.value; }
    });

    document.addEventListener('click', function (e) {
        if (menuId !== null && !e.target.closest('.ed-menu') && !e.target.closest('[data-aksi="menu"]')) {
            menuId = null; hapusMinta = null; render();
        }
    });

    render();
})();
</script>
<?= $this->endSection() ?>