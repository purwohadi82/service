<?php

namespace App\Controllers;

use App\Models\BengkelModel;
use App\Models\KendaraanModel;
use App\Models\NotifikasiModel;
use App\Models\ServiceItemModel;
use App\Models\ServiceModel;
use App\Models\SparepartModel;

/**
 * Input service kendaraan & monitoring riwayat service.
 *
 * Fitur: tambah, ubah, hapus (soft delete -> deleted_at & deleted_by),
 * serta penambahan spare part baru langsung dari form bila belum ada
 * di data master.
 */
class Service extends BaseController
{
    private ServiceModel $serviceModel;
    private ServiceItemModel $itemModel;
    private KendaraanModel $kendaraanModel;

    /** Pesan terakhir dari pembuatan spare part baru. */
    private string $errorSparepart = '';

    public function __construct()
    {
        $this->serviceModel   = new ServiceModel();
        $this->itemModel      = new ServiceItemModel();
        $this->kendaraanModel = new KendaraanModel();
    }

    /**
     * Halaman daftar input service yang sudah dilakukan.
     * Hanya menampilkan data aktif (deleted_at & deleted_by NULL).
     */
    public function index()
    {
        $userId = user_id();

        $filter = [
            'q'         => trim((string) $this->request->getGet('q')),
            'kendaraan' => (int) $this->request->getGet('kendaraan'),
            'status'    => (string) $this->request->getGet('status'),
            'bulan'     => (string) $this->request->getGet('bulan'),
        ];

        $rows = $this->serviceModel->monitoring($userId, $filter);

        $totalBiaya = 0.0;
        foreach ($rows as $r) {
            $totalBiaya += (float) $r->total_biaya;
        }

        return $this->renderPage('service/index', [
            'title'      => 'Daftar Input Service',
            'rows'       => $rows,
            'filter'     => $filter,
            'kendaraan'  => $this->kendaraanMilik(),
            'totalBiaya' => $totalBiaya,
        ]);
    }

    /**
     * Form input service kendaraan (tambah baru).
     */
    public function create()
    {
        $kendaraan = $this->kendaraanMilik();

        if ($kendaraan === []) {
            session()->setFlashdata('error', 'Tambahkan data kendaraan terlebih dahulu.');

            return redirect()->to(site_url('kendaraan/create'));
        }

        return $this->renderPage('service/form', [
            'title'     => 'Input Service',
            'row'       => null,
            'items'     => [],
            'kendaraan' => $kendaraan,
            'bengkel'   => $this->daftarBengkel(),
            'sparepart' => $this->daftarSparepart(),
        ]);
    }

    /**
     * Form ubah data service yang sudah ada.
     */
    public function edit($id)
    {
        $row       = $this->milik((int) $id);
        $kendaraan = $this->kendaraanMilik();

        if ($row === null) {
            return redirect()->to(site_url('service'))->with('error', 'Data service tidak ditemukan.');
        }

        if ($kendaraan === []) {
            session()->setFlashdata('error', 'Tambahkan data kendaraan terlebih dahulu.');

            return redirect()->to(site_url('kendaraan/create'));
        }

        return $this->renderPage('service/form', [
            'title'     => 'Ubah Data Service',
            'row'       => $row,
            'items'     => $this->itemModel->forService((int) $id),
            'kendaraan' => $kendaraan,
            'bengkel'   => $this->daftarBengkel(),
            'sparepart' => $this->daftarSparepart(),
        ]);
    }

    /**
     * Simpan data service + rincian spare part.
     *
     * Dipakai untuk TAMBAH (id kosong/0) dan UBAH (id terisi).
     * Bila ada item dengan spare part yang belum terdaftar, baris baru
     * otomatis dibuat ke tabel `sparepart` sebelum rincian disimpan.
     */
    public function save()
    {
        $userId = user_id();
        $id     = (int) $this->request->getPost('id');

        $kendaraanId = (int) $this->request->getPost('kendaraan_id');
        $kendaraan   = $this->kendaraanModel->where('id', $kendaraanId)->where('user_id', $userId)->first();

        if ($kendaraan === null) {
            return redirect()->back()->withInput()->with('error', 'Kendaraan tidak ditemukan.');
        }

        if ($id > 0 && $this->milik($id) === null) {
            return redirect()->to(site_url('service'))->with('error', 'Data service tidak ditemukan.');
        }

        if (! $this->validate([
            'kendaraan_id'          => 'required|integer',
            'tanggal'               => 'required|valid_date',
            'bengkel_id'            => 'permit_empty|integer',
            'odometer'              => 'permit_empty|integer|greater_than_equal_to[0]',
            'keluhan'               => 'permit_empty|max_length[1000]',
            'teknisi'               => 'permit_empty|max_length[100]',
            'biaya_jasa'            => 'permit_empty|numeric|greater_than_equal_to[0]',
            'sp_id.*'               => 'permit_empty|integer',
            'sp_qty.*'              => 'permit_empty|integer|greater_than_equal_to[1]',
            'sp_harga.*'            => 'permit_empty|numeric|greater_than_equal_to[0]',
            'sp_nama.*'             => 'permit_empty|max_length[120]',
            'sp_kode.*'             => 'permit_empty|max_length[30]',
            'sp_jenis.*'            => 'permit_empty|in_list[roda2,roda4,semua]',
            'status'                => 'required|in_list[dijadwalkan,diproses,selesai]',
            'catatan'               => 'permit_empty|max_length[1000]',
            'next_service_date'     => 'permit_empty|valid_date',
            'next_service_odometer' => 'permit_empty|integer|greater_than_equal_to[0]',
        ], [
            'tanggal.valid_date' => 'Format tanggal tidak valid.',
        ])) {
            return redirect()->back()->withInput()->with('error', $this->pesanValidasi('Periksa kembali form input service.'));
        }

        // --------------------------------------------------------
        // Rincian spare part (dihitung dulu agar total biaya akurat)
        // --------------------------------------------------------
        $spIds   = (array) $this->request->getPost('sp_id');
        $qtys    = (array) $this->request->getPost('sp_qty');
        $hargas  = (array) $this->request->getPost('sp_harga');
        $spNama  = (array) ($this->request->getPost('sp_nama') ?? []);
        $spKode  = (array) ($this->request->getPost('sp_kode') ?? []);
        $spJenis = (array) ($this->request->getPost('sp_jenis') ?? []);

        $sparepartModel = new SparepartModel();
        $rincian        = [];
        $totalParts     = 0.0;

        foreach ($spIds as $i => $spIdRaw) {
            $qty = isset($qtys[$i]) ? (int) $qtys[$i] : 0;

            if ($qty <= 0) {
                continue;
            }

            $hargaInput = isset($hargas[$i]) ? trim((string) $hargas[$i]) : '';
            $harga      = $hargaInput !== '' ? (float) preg_replace('/\D/', '', $hargaInput) : 0.0;

            if ($harga < 0) {
                $harga = 0.0;
            }

            $spId = (int) $spIdRaw;

            if ($spId > 0) {
                $sp = $sparepartModel->find($spId);

                if ($sp === null) {
                    continue;
                }

                // Harga satuan diinput manual pada form; bila kosong,
                // pakai harga default dari data master spare part.
                if ($harga <= 0) {
                    $harga = (float) round((float) $sp->harga);
                }

                $rincian[] = [
                    'sparepart_id' => $spId,
                    'nama'         => $sp->nama,
                    'qty'          => $qty,
                    'harga'        => $harga,
                    'baru'         => false,
                ];
            } else {
                // Spare part belum ada di data master -> akan dibuat baru.
                $namaBaru = trim((string) ($spNama[$i] ?? ''));

                if ($namaBaru === '') {
                    return redirect()->back()->withInput()->with(
                        'error',
                        'Pilih spare part pada daftar, atau lengkapi nama spare part baru untuk setiap item.'
                    );
                }

                $rincian[] = [
                    'sparepart_id' => 0,
                    'nama'         => $namaBaru,
                    'qty'          => $qty,
                    'harga'        => $harga,
                    'baru'         => true,
                    'kode'         => trim((string) ($spKode[$i] ?? '')),
                    'jenis'        => (string) ($spJenis[$i] ?? 'semua'),
                ];
            }

            $totalParts += $harga * $qty;
        }

        $biayaJasa = (float) preg_replace('/\D/', '', (string) ($this->request->getPost('biaya_jasa') ?? ''));
        $total     = $totalParts + $biayaJasa;

        $data = [
            'user_id'               => $userId,
            'kendaraan_id'          => $kendaraanId,
            'bengkel_id'            => $this->request->getPost('bengkel_id') ? (int) $this->request->getPost('bengkel_id') : null,
            'tanggal'               => $this->request->getPost('tanggal'),
            'odometer'              => $this->request->getPost('odometer') !== '' ? (int) $this->request->getPost('odometer') : null,
            'keluhan'               => trim((string) $this->request->getPost('keluhan')) ?: null,
            'teknisi'               => trim((string) $this->request->getPost('teknisi')) ?: null,
            'biaya_jasa'            => $biayaJasa,
            'total_biaya'           => $total,
            'status'                => $this->request->getPost('status'),
            'catatan'               => trim((string) $this->request->getPost('catatan')) ?: null,
            'next_service_date'     => $this->request->getPost('next_service_date') ?: null,
            'next_service_odometer' => $this->request->getPost('next_service_odometer') !== ''
                ? (int) $this->request->getPost('next_service_odometer') : null,
        ];

        $db = db_connect();
        $db->transBegin();

        try {
            if ($id > 0) {
                // UBAH: perbarui header lalu ganti seluruh rincian item.
                if ($this->serviceModel->update($id, $data) === false) {
                    throw new \RuntimeException($this->pesanValidasi('Gagal memperbarui data service.'));
                }

                $serviceId = $id;
                $this->itemModel->where('service_id', $id)->delete();
            } else {
                $serviceId = $this->serviceModel->insert($data, true);

                if ($serviceId === false || $serviceId === null || (int) $serviceId <= 0) {
                    throw new \RuntimeException($this->pesanValidasi('Gagal menyimpan data service.'));
                }
            }

            foreach ($rincian as $item) {
                $sparepartId = (int) $item['sparepart_id'];

                if ($item['baru']) {
                    $sparepartId = $this->buatSparepartBaru($item);

                    if ($sparepartId === null) {
                        throw new \RuntimeException($this->errorSparepart);
                    }
                }

                $this->itemModel->insert([
                    'service_id'   => $serviceId,
                    'sparepart_id' => $sparepartId,
                    'nama'         => $item['nama'],
                    'qty'          => $item['qty'],
                    'harga_satuan' => $item['harga'],
                    'subtotal'     => $item['harga'] * $item['qty'],
                ]);
            }

            if ($db->transStatus() === false) {
                throw new \RuntimeException('Gagal menyimpan data service.');
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();

            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan data service. ' . $e->getMessage());
        }

        session()->setFlashdata(
            'success',
            $id > 0 ? 'Data service berhasil diperbarui.' : 'Data service berhasil disimpan.'
        );

        return redirect()->to(site_url('service/detail/' . $serviceId));
    }

    /**
     * Detail satu data service.
     */
    public function detail($id)
    {
        $row = $this->serviceModel
            ->select('service.*, k.merk, k.tipe, k.no_pol, k.jenis, b.nama AS nama_bengkel, b.alamat AS alamat_bengkel, b.telepon AS telp_bengkel')
            ->join('kendaraan k', 'k.id = service.kendaraan_id')
            ->join('bengkel b', 'b.id = service.bengkel_id', 'left')
            ->where('service.id', (int) $id)
            ->where('service.user_id', user_id())
            ->where('service.deleted_at IS NULL')
            ->where('service.deleted_by IS NULL')
            ->first();

        if ($row === null) {
            return redirect()->to(site_url('service'))->with('error', 'Data service tidak ditemukan.');
        }

        $pengingat = (new NotifikasiModel())->forKendaraan(user_id(), (int) $row->kendaraan_id);

        return $this->renderPage('service/detail', [
            'title'     => 'Detail Service',
            'row'       => $row,
            'items'     => $this->itemModel->forService((int) $id),
            'pengingat' => $pengingat,
        ]);
    }

    /**
     * Ubah status service.
     */
    public function status($id)
    {
        $row = $this->milik((int) $id);

        if ($row === null) {
            return redirect()->to(site_url('service'))->with('error', 'Data service tidak ditemukan.');
        }

        $status = (string) $this->request->getPost('status');
        if (! in_array($status, ['dijadwalkan', 'diproses', 'selesai'], true)) {
            return redirect()->back()->with('error', 'Status tidak valid.');
        }

        $this->serviceModel->update((int) $id, ['status' => $status]);

        return redirect()->back()->with('success', 'Status service diperbarui menjadi "' . $status . '".');
    }

    /**
     * Hapus data service (SOFT DELETE).
     *
     * Data tidak dibuang dari tabel: `deleted_at` dan `deleted_by`
     * diisi, lalu daftar service menyaring kedua kolom tersebut agar
     * hanya menampilkan data yang masih aktif.
     */
    public function delete($id)
    {
        $row = $this->milik((int) $id);

        if ($row === null) {
            return redirect()->to(site_url('service'))->with('error', 'Data service tidak ditemukan.');
        }

        $this->serviceModel->softDelete((int) $id, (int) user_id());

        return redirect()->to(site_url('service'))->with('success', 'Data service dihapus.');
    }

    /**
     * API JSON detail kendaraan (untuk form input service).
     */
    public function apiKendaraan($id)
    {
        $row = $this->kendaraanModel->where('id', (int) $id)->where('user_id', user_id())->first();

        if ($row === null) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Kendaraan tidak ditemukan']);
        }

        return $this->response->setJSON($row);
    }

    /**
     * Data kendaraan milik user (dropdown form input service).
     *
     * @return array<int, object>
     */
    private function kendaraanMilik(): array
    {
        return $this->kendaraanModel->milikUser((int) user_id());
    }

    /**
     * @return array<int, object>
     */
    private function daftarBengkel(): array
    {
        return (new BengkelModel())->orderBy('nama', 'ASC')->findAll();
    }

    /**
     * @return array<int, object>
     */
    private function daftarSparepart(): array
    {
        return (new SparepartModel())->orderBy('kode', 'ASC')->findAll();
    }

    /**
     * Susun pesan validasi menjadi satu kalimat.
     */
    private function pesanValidasi(string $prefix): string
    {
        $errors = $this->validator->getErrors();

        if ($errors === []) {
            return trim($prefix);
        }

        return trim($prefix . ' ' . implode(' ', array_unique($errors)));
    }

    /**
     * Buat satu baris spare part baru dari form input service.
     *
     * @param array{nama:string,kode?:string,jenis?:string,harga:float} $item
     *
     * @return int|null id spare part bila berhasil, null bila gagal
     */
    private function buatSparepartBaru(array $item): ?int
    {
        $this->errorSparepart = '';

        $model = new SparepartModel();
        $nama  = trim((string) ($item['nama'] ?? ''));

        if ($nama === '') {
            $this->errorSparepart = 'Nama spare part baru wajib diisi.';

            return null;
        }

        $jenis = (string) ($item['jenis'] ?? 'semua');
        if (! in_array($jenis, ['roda2', 'roda4', 'semua'], true)) {
            $jenis = 'semua';
        }

        $harga = (float) ($item['harga'] ?? 0);
        if ($harga < 0) {
            $harga = 0.0;
        }

        $kode = trim((string) ($item['kode'] ?? ''));

        if ($kode === '') {
            $kode = $this->kodeSparepartOtomatis();
        } elseif ($model->where('kode', $kode)->first() !== null) {
            $this->errorSparepart = 'Kode spare part "' . $kode . '" sudah dipakai. Kosongkan kode untuk otomatis.';

            return null;
        }

        // Pastikan kode hasil generate benar-benar unik.
        $maxCoba = 5;
        while ($model->where('kode', $kode)->first() !== null && $maxCoba-- > 0) {
            $kode = $this->kodeSparepartOtomatis(true);
        }

        if ($model->where('kode', $kode)->first() !== null) {
            $this->errorSparepart = 'Gagal membuat kode spare part otomatis, isi kode secara manual.';

            return null;
        }

        $id = $model->insert([
            'kode'            => $kode,
            'nama'            => $nama,
            'jenis_kendaraan' => $jenis,
            'harga'           => $harga,
            'satuan'          => 'pcs',
            'stok'            => 0,
        ], true);

        if ($id === false || $id === null || (int) $id <= 0) {
            $this->errorSparepart = implode(' ', $model->pesanValidasi());

            return null;
        }

        return (int) $id;
    }

    /**
     * Kode spare part otomatis berikutnya (SP-0001, SP-0002, ...).
     *
     * @param bool $paksaNaik paksa memakai nomor terbesar + 1
     *                        (dipakai saat kode hasil generate duplikat)
     */
    private function kodeSparepartOtomatis(bool $paksaNaik = false): string
    {
        $last   = (new SparepartModel())->selectMax('kode')->get()->getRow();
        $nomor  = ((int) preg_replace('/\D/', '', (string) ($last->kode ?? ''))) + 1;

        if ($paksaNaik) {
            $nomor++;
        }

        return 'SP-' . str_pad((string) $nomor, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Catatan service milik user yang belum dihapus.
     */
    private function milik(int $id): ?object
    {
        return $this->serviceModel
            ->where('service.id', $id)
            ->where('service.user_id', user_id())
            ->where('service.deleted_at IS NULL')
            ->where('service.deleted_by IS NULL')
            ->first();
    }
}
