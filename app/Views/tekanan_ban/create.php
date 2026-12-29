<a href="<?= site_url('tekanan_ban') ?>" class="btn btn-link btn-sm px-0 mb-2 text-decoration-none">
    <i class="bi bi-arrow-left"></i> Kembali ke monitoring tekanan ban
</a>

<h1 class="page-title">Input Tekanan Ban</h1>
<p class="page-subtitle">Catat tekanan ban kendaraan pada tanggal tertentu (dalam kPa).</p>

<form action="<?= site_url('tekanan_ban/save') ?>" method="post" id="formTekananBan">
    <div class="card mb-3">
        <div class="card-header"><i class="bi bi-speedometer2 me-1"></i> Kendaraan &amp; Tekanan Ban</div>
        <div class="card-body">

            <div class="mb-3">
                <label class="form-label req" for="kendaraan_id">Kendaraan</label>
                <select class="form-select" id="kendaraan_id" name="kendaraan_id" required>
                    <option value="">-- Pilih kendaraan --</option>
                    <?php foreach ($kendaraan as $k): ?>
                        <option value="<?= $k->id ?>" data-jenis="<?= $k->jenis ?>"
                            <?= (string) old('kendaraan_id') === (string) $k->id ? 'selected' : '' ?>>
                            <?= esc($k->merk . ' ' . ($k->tipe ?? '') . ($k->no_pol ? ' - ' . $k->no_pol : '')) ?>
                            (<?= $k->jenis === 'roda4' ? 'Roda 4' : 'Roda 2' ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Jumlah input tekanan otomatis menyesuaikan jenis roda kendaraan.</div>
                <div class="form-text d-none" id="hint_jenis"></div>
            </div>

            <div class="row g-2" id="tekanan_inputs">
                <!-- Roda 2 : 2 input (depan & belakang) -->
                <div class="col-6 mb-3 input-tekanan" data-jenis="roda2">
                    <label class="form-label req" for="tekanan_depan">Tekanan Ban Depan (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_depan" name="tekanan_depan"
                           data-roda="depan" min="0" step="any" placeholder="Contoh: 240.5"
                           value="<?= esc(old('tekanan_depan')) ?>">
                    <div class="form-text">Rata-rata ban siap pakai ± 240 kPa.</div>
                </div>
                <div class="col-6 mb-3 input-tekanan" data-jenis="roda2">
                    <label class="form-label req" for="tekanan_belakang">Tekanan Ban Belakang (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_belakang" name="tekanan_belakang"
                           data-roda="belakang" min="0" step="any" placeholder="Contoh: 240.5"
                           value="<?= esc(old('tekanan_belakang')) ?>">
                    <div class="form-text">Rata-rata ban siap pakai ± 240 kPa.</div>
                </div>

                <!-- Roda 4 : 4 input (depan kiri/kanan, belakang kiri/kanan) -->
                <div class="col-6 mb-3 input-tekanan" data-jenis="roda4">
                    <label class="form-label req" for="tekanan_depan_kiri">Tekanan Ban Depan Kiri (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_depan_kiri" name="tekanan_depan_kiri"
                           data-roda="depan_kiri" min="0" step="any" placeholder="Contoh: 240.5"
                           value="<?= esc(old('tekanan_depan_kiri')) ?>">
                </div>
                <div class="col-6 mb-3 input-tekanan" data-jenis="roda4">
                    <label class="form-label req" for="tekanan_depan_kanan">Tekanan Ban Depan Kanan (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_depan_kanan" name="tekanan_depan_kanan"
                           data-roda="depan_kanan" min="0" step="any" placeholder="Contoh: 240.5"
                           value="<?= esc(old('tekanan_depan_kanan')) ?>">
                </div>
                <div class="col-6 mb-3 input-tekanan" data-jenis="roda4">
                    <label class="form-label req" for="tekanan_belakang_kiri">Tekanan Ban Belakang Kiri (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_belakang_kiri" name="tekanan_belakang_kiri"
                           data-roda="belakang_kiri" min="0" step="any" placeholder="Contoh: 240.5"
                           value="<?= esc(old('tekanan_belakang_kiri')) ?>">
                </div>
                <div class="col-6 mb-3 input-tekanan" data-jenis="roda4">
                    <label class="form-label req" for="tekanan_belakang_kanan">Tekanan Ban Belakang Kanan (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_belakang_kanan" name="tekanan_belakang_kanan"
                           data-roda="belakang_kanan" min="0" step="any" placeholder="Contoh: 240.5"
                           value="<?= esc(old('tekanan_belakang_kanan')) ?>">
                </div>
            </div>

            <!-- Tekanan sebelumnya PER RODA: diinput manual & OPSIONAL -->
            <div class="row g-2" id="sebelumnya_inputs">
                <!-- Roda 2 : 2 input (depan & belakang) -->
                <div class="col-6 mb-3 input-sebelumnya" data-jenis="roda2">
                    <label class="form-label" for="tekanan_sebelumnya_depan">Tekanan Sebelumnya Depan (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_sebelumnya_depan" name="tekanan_sebelumnya_depan"
                           data-roda="depan" min="0" step="any" placeholder="Contoh: 235.5"
                           value="<?= esc(old('tekanan_sebelumnya_depan')) ?>">
                    <div class="form-text">Opsional — isi bila mengetahui tekanan pemeriksaan sebelumnya.</div>
                </div>
                <div class="col-6 mb-3 input-sebelumnya" data-jenis="roda2">
                    <label class="form-label" for="tekanan_sebelumnya_belakang">Tekanan Sebelumnya Belakang (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_sebelumnya_belakang" name="tekanan_sebelumnya_belakang"
                           data-roda="belakang" min="0" step="any" placeholder="Contoh: 235.5"
                           value="<?= esc(old('tekanan_sebelumnya_belakang')) ?>">
                    <div class="form-text">Opsional — isi bila mengetahui tekanan pemeriksaan sebelumnya.</div>
                </div>

                <!-- Roda 4 : 4 input (depan kiri/kanan, belakang kiri/kanan) -->
                <div class="col-6 mb-3 input-sebelumnya" data-jenis="roda4">
                    <label class="form-label" for="tekanan_sebelumnya_depan_kiri">Tekanan Sebelumnya Depan Kiri (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_sebelumnya_depan_kiri" name="tekanan_sebelumnya_depan_kiri"
                           data-roda="depan_kiri" min="0" step="any" placeholder="Contoh: 235.5"
                           value="<?= esc(old('tekanan_sebelumnya_depan_kiri')) ?>">
                    <div class="form-text">Opsional — isi bila mengetahui tekanan pemeriksaan sebelumnya.</div>
                </div>
                <div class="col-6 mb-3 input-sebelumnya" data-jenis="roda4">
                    <label class="form-label" for="tekanan_sebelumnya_depan_kanan">Tekanan Sebelumnya Depan Kanan (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_sebelumnya_depan_kanan" name="tekanan_sebelumnya_depan_kanan"
                           data-roda="depan_kanan" min="0" step="any" placeholder="Contoh: 235.5"
                           value="<?= esc(old('tekanan_sebelumnya_depan_kanan')) ?>">
                    <div class="form-text">Opsional — isi bila mengetahui tekanan pemeriksaan sebelumnya.</div>
                </div>
                <div class="col-6 mb-3 input-sebelumnya" data-jenis="roda4">
                    <label class="form-label" for="tekanan_sebelumnya_belakang_kiri">Tekanan Sebelumnya Belakang Kiri (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_sebelumnya_belakang_kiri" name="tekanan_sebelumnya_belakang_kiri"
                           data-roda="belakang_kiri" min="0" step="any" placeholder="Contoh: 235.5"
                           value="<?= esc(old('tekanan_sebelumnya_belakang_kiri')) ?>">
                    <div class="form-text">Opsional — isi bila mengetahui tekanan pemeriksaan sebelumnya.</div>
                </div>
                <div class="col-6 mb-3 input-sebelumnya" data-jenis="roda4">
                    <label class="form-label" for="tekanan_sebelumnya_belakang_kanan">Tekanan Sebelumnya Belakang Kanan (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_sebelumnya_belakang_kanan" name="tekanan_sebelumnya_belakang_kanan"
                           data-roda="belakang_kanan" min="0" step="any" placeholder="Contoh: 235.5"
                           value="<?= esc(old('tekanan_sebelumnya_belakang_kanan')) ?>">
                    <div class="form-text">Opsional — isi bila mengetahui tekanan pemeriksaan sebelumnya.</div>
                </div>

                <div class="col-12 mb-3">
                    <div class="p-2 rounded-3 small" id="infoSelisih" style="background:#f4f7fa;color:#5b6b7a">
                        Selisih per roda akan tampil setelah tekanan sebelumnya &amp; tekanan sekarang diisi.
                    </div>
                </div>
            </div>

            <div class="row g-2">
                <div class="col-6 mb-3">
                    <label class="form-label req" for="tanggal">Tanggal</label>
                    <input type="date" class="form-control" id="tanggal" name="tanggal"
                           value="<?= esc(old('tanggal', date('Y-m-d'))) ?>" required>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label" for="keterangan">Keterangan / Riwayat</label>
                    <textarea class="form-control" id="keterangan" name="keterangan" rows="3" maxlength="1000"
                              placeholder="Contoh: pemeriksaan ban di bengkel, tekanan awal, atau catatan lain..."><?= esc(old('keterangan')) ?></textarea>
                </div>
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-brand w-100 py-2 mb-2">
        <i class="bi bi-save me-1"></i> Simpan Data Tekanan Ban
    </button>
</form>

<script>
    (function () {
        var select    = document.getElementById('kendaraan_id');
        var blokTekanan = document.querySelectorAll('.input-tekanan');
        var blokSebelum = document.querySelectorAll('.input-sebelumnya');

        // Tampilkan/sembunyikan input mengikuti jenis roda kendaraan.
        // - input tekanan (wajib) : required saat tampil, disabled saat sembunyi
        // - input sebelumnya (opsional) : tidak pernah required, disabled saat sembunyi
        //   agar nilainya tidak ikut terkirim (kolomnya tetap NULL).
        function sync() {
            var pilihan = select && select.selectedOptions.length > 0 ? select.selectedOptions[0] : null;
            var jenis   = pilihan && pilihan.dataset.jenis ? pilihan.dataset.jenis : '';

            blokTekanan.forEach(function (el) {
                var cocok = jenis !== '' && el.getAttribute('data-jenis') === jenis;
                el.classList.toggle('d-none', !cocok);

                var field = el.querySelector('input');
                if (field) {
                    field.required  = cocok;
                    field.disabled  = !cocok;
                }
            });

            blokSebelum.forEach(function (el) {
                var cocok = jenis !== '' && el.getAttribute('data-jenis') === jenis;
                el.classList.toggle('d-none', !cocok);

                var field = el.querySelector('input');
                if (field) {
                    field.required = false;      // selalu opsional
                    field.disabled = !cocok;     // sembunyikan => jangan ikut terkirim
                }
            });

            // Pesan bantuan: jumlah input tekanan & sebelumnya sesuai jenis kendaraan.
            var hint = document.getElementById('hint_jenis');
            if (hint) {
                if (jenis === '') {
                    hint.classList.add('d-none');
                } else {
                    hint.classList.remove('d-none');
                    hint.textContent = jenis === 'roda4'
                        ? 'Roda 4 → 4 input tekanan (depan kiri/kanan, belakang kiri/kanan) + 4 input sebelumnya (opsional).'
                        : 'Roda 2 → 2 input tekanan (depan & belakang) + 2 input sebelumnya (opsional).';
                }
            }

            hitungSelisih();
        }

        // Cari input tekanan sebelumnya yang se-roda dengan input tekanan sekarang.
        function cariSebelum(roda) {
            var hasil = null;
            blokSebelum.forEach(function (el) {
                if (hasil) {
                    return;
                }
                if (el.classList.contains('d-none')) {
                    return;
                }
                var f = el.querySelector('input');
                if (f && f.dataset.roda === roda && !f.disabled) {
                    hasil = f;
                }
            });
            return hasil;
        }

        // Hitung selisih tiap roda (sekarang - sebelumnya) untuk yang tampil.
        function hitungSelisih() {
            var info = document.getElementById('infoSelisih');
            if (!info) {
                return;
            }

            var baris = [];

            blokTekanan.forEach(function (el) {
                if (el.classList.contains('d-none')) {
                    return;
                }

                var fSekarang = el.querySelector('input');
                if (!fSekarang || fSekarang.disabled || fSekarang.value === '') {
                    return;
                }

                var sekarang = parseFloat(fSekarang.value);
                if (isNaN(sekarang)) {
                    return;
                }

                var roda  = fSekarang.dataset.roda || '';
                var label = roda.replace(/_/g, ' ');
                label = label.charAt(0).toUpperCase() + label.slice(1);

                var fSebelum = cariSebelum(roda);

                if (!fSebelum || fSebelum.value === '') {
                    baris.push('<span class="text-muted">' + label + ': ' + sekarang.toFixed(1)
                        + ' kPa &middot; sebelumnya belum diisi</span>');
                    return;
                }

                var sebelum = parseFloat(fSebelum.value);
                if (isNaN(sebelum)) {
                    return;
                }

                var selisih  = sekarang - sebelum;
                var tanda    = selisih > 0 ? '+' : '';
                var status   = Math.abs(selisih) < 0.05 ? 'tetap' : (selisih < 0 ? 'turun' : 'naik');
                var warna    = status === 'naik' ? '#0d6efd' : (status === 'turun' ? '#dc3545' : '#198754');

                baris.push('<strong>' + label + ':</strong> ' + sekarang.toFixed(1)
                    + ' kPa &middot; sebelumnya ' + sebelum.toFixed(1)
                    + ' &rarr; selisih <span style="color:' + warna + '"><strong>'
                    + tanda + selisih.toFixed(1) + ' kPa (' + status + ')</strong></span>');
            });

            if (baris.length === 0) {
                info.textContent = 'Selisih per roda akan tampil setelah tekanan sebelumnya & tekanan sekarang diisi.';
                return;
            }

            info.innerHTML = baris.join('<br>');
        }

        if (select) {
            select.addEventListener('change', sync);
        }

        // Hitung ulang saat user mengetik tekanan sekarang / sebelumnya.
        document.addEventListener('input', function (e) {
            var t = e.target;
            if (!t || t.type !== 'number') {
                return;
            }
            if (t.closest && (t.closest('.input-tekanan') || t.closest('.input-sebelumnya'))) {
                hitungSelisih();
            }
        });

        sync();
    })();
</script>
