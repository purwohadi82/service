<?php
$subtotalParts = 0;
foreach ($items as $i) {
    $subtotalParts += (float) $i->subtotal;
}
$jatuh = $row->next_service_date ? status_jatuh_tempo($row->next_service_date) : null;
$bukti = $bukti ?? [];
?>

<div class="d-flex justify-content-between align-items-center mb-2">
    <div>
        <h1 class="page-title">Detail Service</h1>
        <p class="page-subtitle">Catatan service #<?= (int) $row->id ?></p>
    </div>
    <a href="<?= site_url('service') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</div>

<!-- Ringkasan -->
<div class="hero mb-3">
    <div class="d-flex justify-content-between align-items-start">
        <div>
            <h5><?= esc($row->merk . ' ' . ($row->tipe ?? '')) ?></h5>
            <div class="hero-value"><?= rupiah($row->total_biaya) ?></div>
            <div class="hero-meta">
                <?= tanggal_id($row->tanggal) ?>
                <?php if ($row->no_pol): ?> &middot; <?= esc($row->no_pol) ?><?php endif; ?>
                <?php if ($row->odometer): ?> &middot; <?= number_format((int) $row->odometer) ?> km<?php endif; ?>
            </div>
        </div>
        <div style="position:relative;z-index:1"><?= badge_status($row->status) ?></div>
    </div>
</div>

<?php if ($jatuh !== null): ?>
    <div class="alert alert-light border d-flex justify-content-between align-items-center mb-3">
        <div>
            <i class="bi bi-bell-fill text-warning me-1"></i>
            <strong>Service berikutnya:</strong> <?= tanggal_id($row->next_service_date) ?>
            <?php if ($row->next_service_odometer): ?>
                <div class="small text-muted">atau odometer <?= number_format((int) $row->next_service_odometer) ?> km</div>
            <?php endif; ?>
        </div>
        <span class="badge <?= $jatuh['class'] ?>"><?= $jatuh['label'] ?></span>
    </div>
<?php endif; ?>

<!-- Informasi -->
<div class="card mb-3">
    <div class="detail-group">
        <div class="detail-label">Bengkel</div>
        <div class="detail-value"><?= esc($row->nama_bengkel ?? 'Tidak ditentukan') ?></div>
        <?php if ($row->alamat_bengkel): ?><div class="small text-muted"><i class="bi bi-geo-alt"></i> <?= esc($row->alamat_bengkel) ?></div><?php endif; ?>
        <?php if ($row->telp_bengkel): ?><div class="small text-muted"><i class="bi bi-telephone"></i> <?= esc($row->telp_bengkel) ?></div><?php endif; ?>
    </div>

    <div class="detail-group">
        <div class="detail-label">Keluhan / Pekerjaan</div>
        <div class="detail-value" style="font-weight:500"><?= nl2br(esc($row->keluhan ?? '-')) ?></div>
    </div>

    <div class="detail-group">
        <div class="row">
            <div class="col-6">
                <div class="detail-label">Teknisi</div>
                <div class="detail-value"><?= esc($row->teknisi ?? '-') ?></div>
            </div>
            <div class="col-6">
                <div class="detail-label">Dicatat</div>
                <div class="detail-value"><?= tanggal_id($row->created_at, true) ?></div>
            </div>
        </div>
    </div>

    <?php if ($row->catatan): ?>
        <div class="detail-group">
            <div class="detail-label">Catatan</div>
            <div class="detail-value" style="font-weight:500"><?= nl2br(esc($row->catatan)) ?></div>
        </div>
    <?php endif; ?>
</div>

<!-- Rincian biaya -->
<div class="card mb-3">
    <div class="card-header"><i class="bi bi-receipt me-1"></i> Rincian Biaya</div>

    <?php if ($items === []): ?>
        <div class="p-3 text-muted small">Tidak ada spare part terpakai.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th>Spare Part</th>
                        <th class="text-center" style="width:56px">Qty</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $i): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= esc($i->nama) ?></div>
                                <div class="small text-muted"><?= rupiah($i->harga_satuan) ?> / pcs</div>
                            </td>
                            <td class="text-center"><?= (int) $i->qty ?></td>
                            <td class="text-end fw-semibold"><?= rupiah($i->subtotal) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="2" class="text-end text-muted small">Subtotal spare part</td>
                        <td class="text-end"><?= rupiah($subtotalParts) ?></td>
                    </tr>
                    <tr>
                        <td colspan="2" class="text-end text-muted small">Biaya jasa</td>
                        <td class="text-end"><?= rupiah($row->biaya_jasa) ?></td>
                    </tr>
                    <tr class="table-light">
                        <td colspan="2" class="text-end fw-bold">Total</td>
                        <td class="text-end fw-bold" style="color:#0b4a6f"><?= rupiah($row->total_biaya) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Bukti pembayaran -->
<div class="card mb-3">
    <div class="card-header"><i class="bi bi-credit-card me-1"></i> Bukti Pembayaran</div>

    <?php if ($bukti === []): ?>
        <div class="p-3 small text-muted">
            Belum ada bukti pembayaran. Unggah foto transfer, struk, atau kuitansi PDF
            pada formulir di bawah.
        </div>
    <?php else: ?>
        <?php foreach ($bukti as $b):
            $isGambar  = str_starts_with((string) $b->mime_type, 'image/');
            $pathFile  = FCPATH . 'uploads/bukti_pembayaran/' . basename((string) $b->nama_file);
            $adaFile   = is_file($pathFile);
            ?>
            <div class="list-row">
                <a class="thumb" href="<?= site_url('service/bukti/lihat/' . (int) $b->id) ?>"
                   target="_blank" rel="noopener" title="Lihat bukti pembayaran">
                    <?php if ($isGambar && $adaFile): ?>
                        <img src="<?= base_url('uploads/bukti_pembayaran/' . rawurlencode($b->nama_file)) ?>"
                             alt="<?= esc($b->nama_asli ?? 'Bukti pembayaran') ?>">
                    <?php else: ?>
                        <i class="bi <?= $isGambar ? 'bi-image' : 'bi-file-earmark-pdf' ?>"></i>
                    <?php endif; ?>
                </a>

                <div class="row-main">
                    <div class="row-title"><?= esc($b->nama_asli ?? $b->nama_file) ?></div>
                    <div class="row-sub">
                        <?= tanggal_id((string) $b->created_at, true) ?><?= $b->keterangan ? ' &middot; ' . esc($b->keterangan) : '' ?><?= (int) $b->ukuran > 0 ? ' &middot; ' . number_format((int) $b->ukuran / 1024, 1, ',', '.') . ' KB' : '' ?>
                        <div class="mt-1">
                            <a href="<?= site_url('service/bukti/lihat/' . (int) $b->id) ?>"
                               target="_blank" rel="noopener" class="text-decoration-none">
                                <i class="bi bi-eye me-1"></i>Lihat
                            </a>
                            <span class="mx-1">&middot;</span>
                            <a href="<?= site_url('service/bukti/unduh/' . (int) $b->id) ?>" class="text-decoration-none">
                                <i class="bi bi-download me-1"></i>Unduh
                            </a>
                        </div>
                    </div>
                </div>

                <div class="row-actions">
                    <button type="button" class="btn btn-outline-primary btn-sm"
                            data-bukti-edit="<?= (int) $b->id ?>" title="Ubah bukti pembayaran">
                        <i class="bi bi-pencil-square"></i>
                        <span class="d-none d-sm-inline ms-1">Ubah</span>
                    </button>

                    <form action="<?= site_url('service/bukti/delete/' . (int) $b->id) ?>" method="post"
                          data-confirm="Hapus bukti pembayaran ini? File ikut dihapus dari server.">
                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus bukti pembayaran">
                            <i class="bi bi-trash3"></i>
                            <span class="d-none d-sm-inline ms-1">Hapus</span>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Form ubah: tersembunyi sampai tombol Ubah diklik -->
            <form id="buktiEdit<?= (int) $b->id ?>" class="d-none px-3 pb-3 pt-2" style="background:#fbfcfe"
                  action="<?= site_url('service/bukti/edit/' . (int) $b->id) ?>" method="post"
                  enctype="multipart/form-data">
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-sm-5">
                        <label class="form-label" for="buktiFile<?= (int) $b->id ?>">
                            Ganti file <span class="text-muted fw-normal">(opsional)</span>
                        </label>
                        <input type="file" class="form-control form-control-sm" id="buktiFile<?= (int) $b->id ?>"
                               name="bukti" accept="image/*,.pdf">
                    </div>
                    <div class="col-12 col-sm-5">
                        <label class="form-label" for="buktiKet<?= (int) $b->id ?>">Keterangan</label>
                        <input type="text" class="form-control form-control-sm" id="buktiKet<?= (int) $b->id ?>"
                               name="keterangan_<?= (int) $b->id ?>" maxlength="255"
                               value="<?= esc(old('keterangan_' . (int) $b->id, $b->keterangan ?? '')) ?>">
                    </div>
                    <div class="col-12 col-sm-2 d-grid">
                        <button type="submit" class="btn btn-brand btn-sm">
                            <i class="bi bi-save me-1"></i>Simpan
                        </button>
                    </div>
                </div>
                <div class="form-text mb-0">Kosongkan file bila hanya ingin mengubah keterangan.</div>
            </form>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="card-body">
        <div class="form-text mb-2">
            Format: JPG, JPEG, PNG, WEBP, GIF, BMP, atau PDF. Maksimal 5 MB per file.
        </div>

        <form action="<?= site_url('service/bukti/upload/' . (int) $row->id) ?>" method="post"
              enctype="multipart/form-data" class="row g-2">
            <div class="col-12 col-sm-5">
                <label class="form-label req" for="buktiBaru">File bukti</label>
                <input type="file" class="form-control" id="buktiBaru" name="bukti"
                       accept="image/*,.pdf" required>
            </div>
            <div class="col-12 col-sm-5">
                <label class="form-label" for="buktiKeterangan">Keterangan</label>
                <input type="text" class="form-control" id="buktiKeterangan" name="keterangan"
                       maxlength="255" placeholder="Contoh: Transfer BCA 01 Jan"
                       value="<?= esc(old('keterangan')) ?>">
            </div>
            <div class="col-12 col-sm-2 d-grid">
                <button type="submit" class="btn btn-accent">
                    <i class="bi bi-upload me-1"></i>Unggah
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Ubah status -->
<div class="card mb-3">
    <div class="card-body">
        <div class="detail-label mb-2">Ubah Status Service</div>
        <form action="<?= site_url('service/status/' . $row->id) ?>" method="post" class="d-flex gap-2">
            <select class="form-select form-select-sm" name="status">
                <?php foreach (['dijadwalkan', 'diproses', 'selesai'] as $st): ?>
                    <option value="<?= $st ?>" <?= $row->status === $st ? 'selected' : '' ?>>
                        <?= ucfirst($st) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-brand btn-sm px-3" type="submit"><i class="bi bi-check-lg"></i> Simpan</button>
        </form>
    </div>
</div>

<!-- Pengingat -->
<?php if ($pengingat !== null): ?>
    <div class="card mb-3">
        <div class="list-row">
            <span class="thumb"><i class="bi bi-bell"></i></span>
            <div class="row-main">
                <div class="row-title">Notifikasi service berikutnya</div>
                <div class="row-sub">
                    <?= $pengingat->aktif ? 'Aktif' : 'Nonaktif' ?> &middot;
                    ingatkan <?= (int) $pengingat->sebelum_hari ?> hari sebelum jatuh tempo
                    &middot; pukul <?= esc(substr((string) $pengingat->jam_pengingat, 0, 5)) ?>
                </div>
            </div>
            <div class="row-end">
                <a href="<?= site_url('notifikasi') ?>" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-gear"></i> Atur
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Aksi -->
<div class="d-flex gap-2">
    <a href="<?= site_url('service/create') ?>" class="btn btn-accent flex-fill">
        <i class="bi bi-plus-lg me-1"></i> Input Service Baru
    </a>
    <a href="<?= site_url('service/edit/' . $row->id) ?>" class="btn btn-outline-primary" title="Ubah catatan service">
        <i class="bi bi-pencil-square me-1"></i> Ubah
    </a>
    <form action="<?= site_url('service/delete/' . $row->id) ?>" method="post"
          data-confirm="Hapus catatan service ini? Data tidak hilang permanen (soft delete).">
        <button class="btn btn-outline-danger" type="submit" title="Hapus (soft delete)">
            <i class="bi bi-trash"></i>
        </button>
    </form>
</div>

<script>
    // Buka/tutup form ubah bukti pembayaran per baris.
    (function () {
        'use strict';

        var tombol = document.querySelectorAll('[data-bukti-edit]');
        if (tombol.length === 0) { return; }

        tombol.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var form = document.getElementById('buktiEdit' + btn.getAttribute('data-bukti-edit'));
                if (form) {
                    form.classList.toggle('d-none');
                }
            });
        });
    })();
</script>
