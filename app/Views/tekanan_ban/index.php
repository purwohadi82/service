<div class="d-flex justify-content-between align-items-center mb-2">
    <div>
        <h1 class="page-title">Monitoring Tekanan Ban</h1>
        <p class="page-subtitle">Riwayat input tekanan ban kendaraan (dalam kPa).</p>
    </div>
    <a href="<?= site_url('tekanan_ban/create') ?>" class="btn btn-brand btn-sm px-3">
        <i class="bi bi-plus-lg me-1"></i> Input
    </a>
</div>

<div class="hero mb-3">
    <div class="row align-items-center">
        <div class="col">
            <h5>Rata-rata tekanan</h5>
            <div class="hero-value"><?= number_format($rataRata, 1) ?> kPa</div>
            <div class="hero-meta"><?= $count ?> catatan tekanan ban</div>
        </div>
        <div class="col-auto position-relative" style="z-index:1">
            <i class="bi bi-activity" style="font-size:3rem;opacity:.35"></i>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form action="<?= site_url('tekanan_ban') ?>" method="get" class="row g-2">
            <div class="col-12">
                <input type="search" class="form-control" name="q" placeholder="Cari merk, tipe, no pol, keterangan..."
                       value="<?= esc($filter['q']) ?>">
            </div>

            <div class="col-4">
                <select class="form-select form-select-sm" name="kendaraan">
                    <option value="">Semua Kendaraan</option>
                    <?php foreach ($kendaraan as $k): ?>
                        <option value="<?= $k->id ?>" <?= (int) $filter['kendaraan'] === (int) $k->id ? 'selected' : '' ?>>
                            <?= esc($k->merk . ' ' . ($k->tipe ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-4">
                <input type="month" class="form-control form-control-sm" name="bulan" value="<?= esc($filter['bulan']) ?>">
            </div>

            <div class="col-4 d-flex gap-1">
                <button class="btn btn-brand btn-sm flex-fill" type="submit"><i class="bi bi-funnel me-1"></i>Filter</button>
                <a href="<?= site_url('tekanan_ban') ?>" class="btn btn-outline-secondary btn-sm" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<?php if ($rows === []): ?>
    <div class="empty-state">
        <i class="bi bi-activity"></i>
        Belum ada data tekanan ban yang cocok dengan filter.<br>
        <a href="<?= site_url('tekanan_ban/create') ?>" class="btn btn-brand btn-sm mt-3">
            <i class="bi bi-plus-lg me-1"></i> Input Tekanan Ban
        </a>
    </div>
<?php else: ?>
    <div class="card mb-3">
        <?php foreach ($rows as $r): ?>
            <?php
            // Kolom tekanan per roda yang dipakai catatan ini.
            $kolomRoda = $r->jenis === 'roda4'
                ? [
                    'tekanan_depan_kiri'     => 'Depan Kiri',
                    'tekanan_depan_kanan'    => 'Depan Kanan',
                    'tekanan_belakang_kiri'  => 'Belakang Kiri',
                    'tekanan_belakang_kanan' => 'Belakang Kanan',
                ]
                : [
                    'tekanan_depan'    => 'Depan',
                    'tekanan_belakang' => 'Belakang',
                ];
            ?>
            <a class="list-row" href="<?= site_url('tekanan_ban/detail/' . $r->id) ?>">
                <span class="thumb">
                    <i class="bi <?= $r->jenis === 'roda4' ? 'bi-car-front' : 'bi-bicycle' ?>"></i>
                </span>

                <div class="row-main">
                    <div class="row-title"><?= esc($r->merk . ' ' . ($r->tipe ?? '')) ?></div>
                    <div class="row-sub">
                        <?= tanggal_id($r->tanggal) ?>
                        <?php if ($r->no_pol): ?> &middot; <span class="fw-semibold"><?= esc($r->no_pol) ?></span><?php endif; ?>
                    </div>
                    <div class="row-sub">
                        <?php foreach ($kolomRoda as $kolom => $label): ?>
                            <?php if (isset($r->{$kolom}) && $r->{$kolom} !== null): ?>
                                <span class="badge bg-light text-dark border me-1">
                                    <?= esc($label) ?> <?= number_format((float) $r->{$kolom}, 1) ?>
                                </span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php if (isset($r->tekanan_sebelumnya) && $r->tekanan_sebelumnya !== null): ?>
                            <span class="badge bg-secondary me-1">
                                Rata² sebelumnya <?= number_format((float) $r->tekanan_sebelumnya, 1) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <?php if ($r->keterangan): ?>
                        <div class="row-sub"><i class="bi bi-chat-square-text"></i> <?= esc($r->keterangan) ?></div>
                    <?php endif; ?>
                </div>

                <div class="row-end">
                    <div class="fw-bold" style="color:#0b4a6f;font-size:.92rem"><?= number_format((float) $r->tekanan, 1) ?> kPa</div>
                    <div class="small text-muted">rata-rata</div>
                </div>
            </a>
        <?php endforeach; ?>
    </div>

    <p class="text-center text-muted" style="font-size:.78rem">
        Menampilkan <?= count($rows) ?> catatan tekanan ban
    </p>
<?php endif; ?>
