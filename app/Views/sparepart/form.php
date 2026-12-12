<?php $row = $row ?? null; ?>

<a href="<?= site_url('sparepart') ?>" class="btn btn-link btn-sm px-0 mb-2 text-decoration-none">
    <i class="bi bi-arrow-left"></i> Kembali ke daftar spare part
</a>

<h1 class="page-title"><?= esc($title) ?></h1>
<p class="page-subtitle">Isi kode, nama, jenis kendaraan, dan foto spare part.</p>

<div class="card">
    <div class="card-body">
        <form action="<?= site_url('sparepart/save') ?>" method="post" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= (int) ($row->id ?? 0) ?>">

            <div class="mb-3">
                <label class="form-label req" for="kode">Kode Spare Part</label>
                <input type="text" class="form-control" id="kode" name="kode" maxlength="30"
                       placeholder="SP-0001" value="<?= esc(old('kode', $row->kode ?? ($nextCode ?? ''))) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label req" for="nama">Nama Spare Part</label>
                <input type="text" class="form-control" id="nama" name="nama" maxlength="120"
                       placeholder="Oli Mesin 10W-40 1L" value="<?= esc(old('nama', $row->nama ?? '')) ?>" required>
            </div>

            <div class="mb-3">
                <label class="form-label req">Jenis Kendaraan</label>
                <div class="btn-group w-100" role="group" aria-label="Jenis kendaraan">
                    <input type="radio" class="btn-check" name="jenis_kendaraan" id="jkRoda2" value="roda2"
                        <?= old('jenis_kendaraan', $row->jenis_kendaraan ?? 'semua') === 'roda2' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-primary" for="jkRoda2"><i class="bi bi-bicycle me-1"></i> Roda 2</label>

                    <input type="radio" class="btn-check" name="jenis_kendaraan" id="jkRoda4" value="roda4"
                        <?= old('jenis_kendaraan', $row->jenis_kendaraan ?? 'semua') === 'roda4' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-primary" for="jkRoda4"><i class="bi bi-car-front me-1"></i> Roda 4</label>

                    <input type="radio" class="btn-check" name="jenis_kendaraan" id="jkSemua" value="semua"
                        <?= old('jenis_kendaraan', $row->jenis_kendaraan ?? 'semua') === 'semua' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-primary" for="jkSemua"><i class="bi bi-diagram-3 me-1"></i> Semua</label>
                </div>
                <div class="form-text">Pilih "Semua" bila spare part cocok untuk roda 2 maupun roda 4.</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="foto">Foto Spare Part <span class="text-muted fw-normal">(opsional, maks 2 MB)</span></label>
                <input type="file" class="form-control" id="foto" name="foto" accept="image/*">
                <div class="form-text">Format: JPG, PNG, WEBP, GIF.</div>

                <?php if (! empty($row->foto)): ?>
                    <div class="mt-2 d-flex align-items-center gap-2">
                        <img src="<?= base_url('uploads/sparepart/' . rawurlencode($row->foto)) ?>"
                             alt="Foto" style="width:70px;height:70px;object-fit:cover;border-radius:12px;border:1px solid #e5edf3">
                        <span class="small text-muted">Foto saat ini (ganti dengan memilih foto baru).</span>
                    </div>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-brand w-100 py-2">
                <i class="bi bi-save me-1"></i> <?= $row ? 'Simpan Perubahan' : 'Tambah Spare Part' ?>
            </button>
        </form>
    </div>
</div>
