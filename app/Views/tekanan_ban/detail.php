<div class="d-flex justify-content-between align-items-center mb-2">
    <div>
        <h1 class="page-title">Detail Tekanan Ban</h1>
        <p class="page-subtitle">Riwayat tekanan ban #<?= (int) $row->id ?></p>
    </div>
    <a href="<?= site_url('tekanan_ban') ?>" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Kembali
    </a>
</div>

<?php
// Daftar kolom tekanan per jenis kendaraan.
$isRoda4   = $row->jenis === 'roda4';
$kolomRoda = $isRoda4
    ? [
        'tekanan_depan_kiri'    => 'Ban Depan Kiri',
        'tekanan_depan_kanan'   => 'Ban Depan Kanan',
        'tekanan_belakang_kiri' => 'Ban Belakang Kiri',
        'tekanan_belakang_kanan'=> 'Ban Belakang Kanan',
      ]
    : [
        'tekanan_depan'    => 'Ban Depan',
        'tekanan_belakang' => 'Ban Belakang',
      ];
?>

<!-- Ringkasan -->
<div class="hero mb-3">
    <div class="d-flex justify-content-between align-items-start">
        <div>
            <h5><?= esc($row->merk . ' ' . ($row->tipe ?? '')) ?></h5>
            <div class="hero-value"><?= number_format((float) $row->tekanan, 1) ?> kPa</div>
            <div class="hero-meta">
                <?= tanggal_id($row->tanggal) ?>
                <?php if ($row->no_pol): ?> &middot; <?= esc($row->no_pol) ?><?php endif; ?>
                &middot; <?= $isRoda4 ? 'Roda 4' : 'Roda 2' ?>
            </div>
        </div>
        <div style="position:relative;z-index:1"><span class="badge bg-info text-dark">Tekanan Ban</span></div>
    </div>
</div>

<!-- Informasi -->
<div class="card mb-3">
    <div class="card-header"><i class="bi bi-info-circle me-1"></i> Informasi</div>
    <div class="card-body">
        <div class="detail-group">
            <div class="detail-label">Kendaraan</div>
            <div class="detail-value"><?= esc($row->merk . ' ' . ($row->tipe ?? '')) ?></div>
            <div class="small text-muted"><?= $isRoda4 ? 'Roda 4' : 'Roda 2' ?></div>
        </div>

        <div class="detail-group">
            <div class="detail-label">Tanggal</div>
            <div class="detail-value"><?= tanggal_id($row->tanggal) ?></div>
        </div>

        <div class="detail-group">
            <div class="detail-label">Tekanan per Ban</div>
            <div class="row g-2 mt-0">
                <?php foreach ($kolomRoda as $kolom => $label): ?>
                    <div class="col-6">
                        <div class="detail-label mb-0"><?= esc($label) ?></div>
                        <div class="detail-value" style="font-weight:500">
                            <?php if (isset($row->{$kolom}) && $row->{$kolom} !== null): ?>
                                <?= number_format((float) $row->{$kolom}, 1) ?> kPa
                            <?php else: ?>
                                <span class="text-muted">-</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php
        $sebelumRata = isset($row->tekanan_sebelumnya) && $row->tekanan_sebelumnya !== null
            ? (float) $row->tekanan_sebelumnya
            : null;
        ?>
        <div class="detail-group">
            <div class="detail-label">Rata-rata Tekanan</div>
            <div class="detail-value" style="font-weight:500"><?= number_format((float) $row->tekanan, 1) ?> kPa</div>
        </div>

        <!-- Tekanan sebelumnya PER BAN + selisihnya -->
        <div class="detail-group">
            <div class="detail-label">Tekanan Sebelumnya per Ban <span class="fw-normal text-muted">(input manual, opsional)</span></div>
            <div class="row g-2 mt-0">
                <?php foreach ($kolomRoda as $kolom => $label): ?>
                    <?php
                    $kolomSebelum = 'tekanan_sebelumnya_' . substr($kolom, strlen('tekanan_'));
                    $sekarang     = isset($row->{$kolom}) && $row->{$kolom} !== null ? (float) $row->{$kolom} : null;
                    $sebelum      = isset($row->{$kolomSebelum}) && $row->{$kolomSebelum} !== null
                        ? (float) $row->{$kolomSebelum}
                        : null;
                    ?>
                    <div class="col-6">
                        <div class="detail-label mb-0"><?= esc($label) ?></div>
                        <div class="detail-value" style="font-weight:500">
                            <?php if ($sebelum !== null): ?>
                                <?= number_format($sebelum, 1) ?> kPa

                                <?php if ($sekarang !== null): ?>
                                    <?php $selisih = $sekarang - $sebelum; ?>
                                    <span class="badge <?= abs($selisih) < 0.05 ? 'bg-secondary' : ($selisih > 0 ? 'bg-warning text-dark' : 'bg-success') ?>">
                                        <?= $selisih > 0 ? '+' : '' ?><?= number_format($selisih, 1) ?> kPa
                                        <?= abs($selisih) < 0.05 ? '(tetap)' : ($selisih > 0 ? '(naik)' : '(turun)') ?>
                                    </span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">Tidak diisi</span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="detail-group">
            <div class="detail-label">Rata-rata Tekanan Sebelumnya</div>
            <div class="detail-value" style="font-weight:500">
                <?php if ($sebelumRata !== null): ?>
                    <?= number_format($sebelumRata, 1) ?> kPa

                    <?php $selisihRata = (float) $row->tekanan - $sebelumRata; ?>
                    <span class="badge <?= abs($selisihRata) < 0.05 ? 'bg-secondary' : ($selisihRata > 0 ? 'bg-warning text-dark' : 'bg-success') ?>">
                        <?= $selisihRata > 0 ? '+' : '' ?><?= number_format($selisihRata, 1) ?> kPa
                        <?= abs($selisihRata) < 0.05 ? '(tetap)' : ($selisihRata > 0 ? '(naik)' : '(turun)') ?>
                    </span>
                <?php else: ?>
                    <span class="text-muted">Tidak diisi</span>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($row->keterangan): ?>
            <div class="detail-group">
                <div class="detail-label">Keterangan / Riwayat</div>
                <div class="detail-value" style="font-weight:500"><?= nl2br(esc($row->keterangan)) ?></div>
            </div>
        <?php endif; ?>

        <div class="detail-group">
            <div class="row">
                <div class="col-6">
                    <div class="detail-label">Dicatat</div>
                    <div class="detail-value"><?= tanggal_id($row->created_at, true) ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Aksi -->
<div class="d-flex gap-2">
    <a href="<?= site_url('tekanan_ban/create') ?>" class="btn btn-accent flex-fill">
        <i class="bi bi-plus-lg me-1"></i> Input Tekanan Ban Baru
    </a>
    <form action="<?= site_url('tekanan_ban/delete/' . $row->id) ?>" method="post"
          data-confirm="Hapus catatan tekanan ban ini?">
        <button class="btn btn-outline-danger" type="submit"><i class="bi bi-trash"></i></button>
    </form>
</div>
