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
                        <option value="<?= $k->id ?>">
                            <?= esc($k->merk . ' ' . ($k->tipe ?? '') . ($k->no_pol ? ' - ' . $k->no_pol : '')) ?>
                            (<?= $k->jenis === 'roda4' ? 'Roda 4' : 'Roda 2' ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="row g-2">
                <div class="col-6 mb-3">
                    <label class="form-label req" for="tanggal">Tanggal</label>
                    <input type="date" class="form-control" id="tanggal" name="tanggal"
                           value="<?= esc(old('tanggal', date('Y-m-d'))) ?>" required>
                </div>
                <div class="col-6 mb-3">
                    <label class="form-label req" for="tekanan">Tekanan (kPa)</label>
                    <input type="number" class="form-control" id="tekanan" name="tekanan" min="0" step="any"
                           placeholder="Contoh: 240.5" value="<?= esc(old('tekanan')) ?>" required>
                    <div class="form-text">Rata-rata ban siap pakai biasanya sekitar 240 kPa.</div>
                </div>
            </div>

            <div class="mb-0">
                <label class="form-label" for="keterangan">Keterangan / Riwayat</label>
                <textarea class="form-control" id="keterangan" name="keterangan" rows="3" maxlength="1000"
                          placeholder="Contoh: pemeriksaan ban di bengkel, tekanan awal, atau catatan lain..."><?= esc(old('keterangan')) ?></textarea>
            </div>
        </div>
    </div>

    <button type="submit" class="btn btn-brand w-100 py-2 mb-2">
        <i class="bi bi-save me-1"></i> Simpan Data Tekanan Ban
    </button>
</form>
