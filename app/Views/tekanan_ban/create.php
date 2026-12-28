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
                           min="0" step="any" placeholder="Contoh: 240.5"
                           value="<?= esc(old('tekanan_depan')) ?>">
                    <div class="form-text">Rata-rata ban siap pakai ± 240 kPa.</div>
                </div>
                <div class="col-6 mb-3 input-tekanan" data-jenis="roda2">
                    <label class="form-label req" for="tekanan_belakang">Tekanan Ban Belakang (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_belakang" name="tekanan_belakang"
                           min="0" step="any" placeholder="Contoh: 240.5"
                           value="<?= esc(old('tekanan_belakang')) ?>">
                    <div class="form-text">Rata-rata ban siap pakai ± 240 kPa.</div>
                </div>

                <!-- Roda 4 : 4 input (depan kiri/kanan, belakang kiri/kanan) -->
                <div class="col-6 mb-3 input-tekanan" data-jenis="roda4">
                    <label class="form-label req" for="tekanan_depan_kiri">Tekanan Ban Depan Kiri (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_depan_kiri" name="tekanan_depan_kiri"
                           min="0" step="any" placeholder="Contoh: 240.5"
                           value="<?= esc(old('tekanan_depan_kiri')) ?>">
                </div>
                <div class="col-6 mb-3 input-tekanan" data-jenis="roda4">
                    <label class="form-label req" for="tekanan_depan_kanan">Tekanan Ban Depan Kanan (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_depan_kanan" name="tekanan_depan_kanan"
                           min="0" step="any" placeholder="Contoh: 240.5"
                           value="<?= esc(old('tekanan_depan_kanan')) ?>">
                </div>
                <div class="col-6 mb-3 input-tekanan" data-jenis="roda4">
                    <label class="form-label req" for="tekanan_belakang_kiri">Tekanan Ban Belakang Kiri (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_belakang_kiri" name="tekanan_belakang_kiri"
                           min="0" step="any" placeholder="Contoh: 240.5"
                           value="<?= esc(old('tekanan_belakang_kiri')) ?>">
                </div>
                <div class="col-6 mb-3 input-tekanan" data-jenis="roda4">
                    <label class="form-label req" for="tekanan_belakang_kanan">Tekanan Ban Belakang Kanan (kPa)</label>
                    <input type="number" class="form-control" id="tekanan_belakang_kanan" name="tekanan_belakang_kanan"
                           min="0" step="any" placeholder="Contoh: 240.5"
                           value="<?= esc(old('tekanan_belakang_kanan')) ?>">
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
        var select = document.getElementById('kendaraan_id');
        var inputs = document.querySelectorAll('.input-tekanan');

        function sync() {
            var pilihan = select && select.selectedOptions.length > 0 ? select.selectedOptions[0] : null;
            var jenis = pilihan && pilihan.dataset.jenis ? pilihan.dataset.jenis : '';

            inputs.forEach(function (el) {
                var cocok = jenis !== '' && el.getAttribute('data-jenis') === jenis;
                el.classList.toggle('d-none', !cocok);

                var field = el.querySelector('input');
                if (field) {
                    field.required = cocok;
                    // Nonaktifkan input tersembunyi agar nilainya tidak ikut terkirim.
                    field.disabled = !cocok;
                }
            });

            // Pesan bantuan: jumlah input tekanan sesuai jenis kendaraan.
            var hint = document.getElementById('hint_jenis');
            if (hint) {
                if (jenis === '') {
                    hint.classList.add('d-none');
                } else {
                    hint.classList.remove('d-none');
                    hint.textContent = jenis === 'roda4'
                        ? 'Roda 4 → 4 input tekanan (depan kiri/kanan, belakang kiri/kanan).'
                        : 'Roda 2 → 2 input tekanan (depan & belakang).';
                }
            }
        }

        if (select) {
            select.addEventListener('change', sync);
            sync();
        }
    })();
</script>
