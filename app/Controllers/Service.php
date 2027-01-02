<?php

namespace App\Controllers;

use App\Models\BengkelModel;
use App\Models\KendaraanModel;
use App\Models\NotifikasiModel;
use App\Models\ServiceBuktiModel;
use App\Models\ServiceItemModel;
use App\Models\ServiceModel;
use App\Models\SparepartModel;

use CodeIgniter\HTTP\DownloadResponse;
use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Input service kendaraan & monitoring riwayat service.
 *
 * Fitur: tambah, ubah, hapus (soft delete -> deleted_at & deleted_by),
 * penambahan spare part baru langsung dari form bila belum ada
 * di data master, serta lampiran bukti pembayaran (unggah, ubah,
 * lihat, unduh, hapus).
 */
class Service extends BaseController
{
    private ServiceModel $serviceModel;
    private ServiceItemModel $itemModel;
    private KendaraanModel $kendaraanModel;
    private ServiceBuktiModel $buktiModel;

    /** Pesan terakhir dari pembuatan spare part baru. */
    private string $errorSparepart = '';

    public function __construct()
    {
        $this->serviceModel   = new ServiceModel();
        $this->itemModel      = new ServiceItemModel();
        $this->kendaraanModel = new KendaraanModel();
        $this->buktiModel     = new ServiceBuktiModel();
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
            'bukti'     => $this->buktiModel->forService((int) $id),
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

    // =========================================================
    // Bukti pembayaran (lampiran)
    // =========================================================

    /**
     * Unggah bukti pembayaran baru untuk satu catatan service.
     *
     * POST dari halaman detail, bukan dari form input service,
     * supaya logika validasi & transaksi save() tidak tersentuh.
     */
    public function buktiUpload($serviceId)
    {
        $serviceId = (int) $serviceId;

        if ($this->milik($serviceId) === null) {
            return redirect()->to(site_url('service'))->with('error', 'Data service tidak ditemukan.');
        }

        [$keterangan, $errorKeterangan] = $this->keteranganBukti();

        if ($errorKeterangan !== null) {
            return redirect()->back()->withInput()->with('error', $errorKeterangan);
        }

        $file = $this->simpanBukti($this->request->getFile('bukti'), $serviceId, true);

        if ($file['error'] !== null) {
            return redirect()->back()->withInput()->with('error', $file['error']);
        }

        $id = $this->buktiModel->insert([
            'service_id' => $serviceId,
            'user_id'    => user_id(),
            'nama_file'  => $file['nama'],
            'nama_asli'  => $file['nama_asli'],
            'mime_type'  => $file['mime'],
            'ukuran'     => $file['ukuran'],
            'keterangan' => $keterangan !== '' ? $keterangan : null,
        ], true);

        if ($id === false || $id === null || (int) $id <= 0) {
            hapus_foto($file['nama'], 'bukti_pembayaran');

            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan bukti pembayaran.');
        }

        session()->setFlashdata('success', 'Bukti pembayaran berhasil diunggah.');

        return redirect()->to(site_url('service/detail/' . $serviceId));
    }

    /**
     * Ubah bukti pembayaran: ganti file dan/atau keterangan.
     *
     * File baru bersifat OPSIONAL — bila tidak ada file baru dikirim,
     * hanya keterangan yang diperbarui.
     */
    public function buktiEdit($id)
    {
        $bukti = $this->milikBukti((int) $id);

        if ($bukti === null) {
            return redirect()->to(site_url('service'))->with('error', 'Bukti pembayaran tidak ditemukan.');
        }

        [$keterangan, $errorKeterangan] = $this->keteranganBukti((int) $bukti->id);

        if ($errorKeterangan !== null) {
            return redirect()->back()->withInput()->with('error', $errorKeterangan);
        }

        $file = $this->simpanBukti($this->request->getFile('bukti'), (int) $bukti->service_id, false);

        if ($file['error'] !== null) {
            return redirect()->back()->withInput()->with('error', $file['error']);
        }

        $data = ['keterangan' => $keterangan !== '' ? $keterangan : null];

        if ($file['nama'] !== null) {
            $data['nama_file'] = $file['nama'];
            $data['nama_asli'] = $file['nama_asli'];
            $data['mime_type'] = $file['mime'];
            $data['ukuran']    = $file['ukuran'];
        }

        if ($this->buktiModel->update((int) $bukti->id, $data) === false) {
            if ($file['nama'] !== null) {
                hapus_foto($file['nama'], 'bukti_pembayaran');
            }

            return redirect()->back()->withInput()->with('error', 'Gagal memperbarui bukti pembayaran.');
        }

        // File lama hanya dibuang setelah baris berhasil diperbarui,
        // agar kegagalan update tidak menghilangkan lampiran lama.
        if ($file['nama'] !== null) {
            hapus_foto($bukti->nama_file, 'bukti_pembayaran');
        }

        session()->setFlashdata('success', 'Bukti pembayaran berhasil diperbarui.');

        return redirect()->to(site_url('service/detail/' . $bukti->service_id));
    }

    /**
     * Hapus bukti pembayaran: baris di database + file fisiknya.
     */
    public function buktiDelete($id)
    {
        $bukti = $this->milikBukti((int) $id);

        if ($bukti === null) {
            return redirect()->to(site_url('service'))->with('error', 'Bukti pembayaran tidak ditemukan.');
        }

        $this->buktiModel->delete((int) $bukti->id);
        hapus_foto($bukti->nama_file, 'bukti_pembayaran');

        session()->setFlashdata('success', 'Bukti pembayaran dihapus.');

        return redirect()->to(site_url('service/detail/' . $bukti->service_id));
    }

    /**
     * Lihat bukti pembayaran di browser (gambar/PDF tampil inline).
     */
    public function buktiLihat($id)
    {
        $bukti = $this->milikBukti((int) $id);

        if ($bukti === null) {
            return redirect()->to(site_url('service'))->with('error', 'Bukti pembayaran tidak ditemukan.');
        }

        $path = $this->pathBukti($bukti);

        if ($path === null) {
            return redirect()->to(site_url('service/detail/' . $bukti->service_id))
                ->with('error', 'File bukti pembayaran tidak ditemukan di server.');
        }

        return $this->responseBukti($bukti, $path)->inline();
    }

    /**
     * Unduh bukti pembayaran (file disimpan ke perangkat user).
     */
    public function buktiUnduh($id)
    {
        $bukti = $this->milikBukti((int) $id);

        if ($bukti === null) {
            return redirect()->to(site_url('service'))->with('error', 'Bukti pembayaran tidak ditemukan.');
        }

        $path = $this->pathBukti($bukti);

        if ($path === null) {
            return redirect()->to(site_url('service/detail/' . $bukti->service_id))
                ->with('error', 'File bukti pembayaran tidak ditemukan di server.');
        }

        return $this->responseBukti($bukti, $path);
    }

    /**
     * Susun response file bukti pembayaran (Content-Disposition default
     * berupa attachment; pemanggil boleh memakai ->inline()).
     */
    private function responseBukti(object $bukti, string $path): DownloadResponse
    {
        $namaAsli = trim((string) ($bukti->nama_asli ?? ''));

        if ($namaAsli === '') {
            $namaAsli = (string) $bukti->nama_file;
        }

        $response = new DownloadResponse($namaAsli, true);
        $response->setFilePath($path);

        // Jenis file disimpan saat unggah; dipakai langsung supaya
        // PDF tampil benar di browser, bukan sekadar diunduh.
        // Charset dikosongkan: PDF/gambar adalah data biner, bukan teks.
        $mime = trim((string) ($bukti->mime_type ?? ''));
        if ($mime !== '') {
            $response->setContentType($mime, '');
        }

        return $response->setFileName($namaAsli);
    }

    /**
     * Path file bukti pembayaran di server (null bila file hilang).
     *
     * Nama file selalu lewat basename() agar path traversal tidak mungkin.
     */
    private function pathBukti(object $bukti): ?string
    {
        $nama = basename((string) $bukti->nama_file);

        if ($nama === '') {
            return null;
        }

        $path = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'bukti_pembayaran'
            . DIRECTORY_SEPARATOR . $nama;

        return is_file($path) ? $path : null;
    }

    /**
     * Satu baris bukti pembayaran milik user yang sedang login.
     *
     * Ikut menyaring catatan service yang sudah dihapus (soft delete),
     * sehingga lampiran data terhapus tidak bisa diakses lagi.
     */
    private function milikBukti(int $id): ?object
    {
        return $this->buktiModel
            ->select('service_bukti_bayar.*')
            ->join('service', 'service.id = service_bukti_bayar.service_id')
            ->where('service_bukti_bayar.id', $id)
            ->where('service.user_id', user_id())
            ->where('service.deleted_at IS NULL')
            ->where('service.deleted_by IS NULL')
            ->first();
    }

    /**
     * Keterangan bukti pembayaran: bersihkan & batasi 255 karakter.
     *
     * Form ubah memakai nama field unik (`keterangan_<id>`) supaya
     * old() tidak menimpa keterangan baris lain saat validasi gagal.
     *
     * @return array{0: string, 1: string|null} [keterangan, pesan error]
     */
    private function keteranganBukti(?int $buktiId = null): array
    {
        $field      = $buktiId !== null ? 'keterangan_' . $buktiId : 'keterangan';
        $keterangan = trim((string) ($this->request->getPost($field) ?? ''));

        if (mb_strlen($keterangan) > 255) {
            return ['', 'Keterangan bukti pembayaran maksimal 255 karakter.'];
        }

        return [$keterangan, null];
    }

    /**
     * Simpan file bukti pembayaran (gambar ATAU PDF) ke
     * `public/uploads/bukti_pembayaran/`.
     *
     * Pemeriksaan sengaja tidak ditaruh di rules validasi supaya
     * pesan errornya spesifik (pola yang sama dengan simpan_foto()).
     *
     * @param \CodeIgniter\HTTP\Files\UploadedFile|null $file  file dari form
     * @param bool $wajib  true bila form mengharuskan ada file
     *
     * @return array{nama:?string, nama_asli:?string, mime:?string, ukuran:int, error:?string}
     *         nama     : nama file tersimpan (null bila tidak ada file baru)
     *         nama_asli: nama file sesuai yang diunggah user
     *         mime     : jenis file dari isi file (null bila tidak ada file baru)
     *         ukuran   : ukuran file dalam byte
     *         error    : pesan error (null bila tidak ada masalah)
     */
    /**
     * Pesan error upload khusus bukti pembayaran.
     *
     * Sengaja terpisah dari pesan_upload_error() (dipakai foto) karena
     * batas bukti pembayaran 5 MB, bukan 2 MB seperti foto.
     */
    private function pesanUploadBukti(int $err): string
    {
        return match ($err) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE =>
                'Ukuran file terlalu besar. Maksimal 5 MB.',
            UPLOAD_ERR_PARTIAL =>
                'File bukti pembayaran gagal diunggah karena transfer terputus. Coba lagi.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE =>
                'Server gagal menyimpan file. Periksa izin folder sementara PHP.',
            UPLOAD_ERR_EXTENSION =>
                'Upload bukti pembayaran dihentikan oleh ekstensi server. Coba format lain.',
            default =>
                'File bukti pembayaran gagal diunggah (kode error ' . $err . '). Coba lagi atau pilih file lain.',
        };
    }

    private function simpanBukti($file, int $serviceId, bool $wajib): array
    {
        $hasil = [
            'nama'      => null,
            'nama_asli' => null,
            'mime'      => null,
            'ukuran'    => 0,
            'error'     => null,
        ];

        // Tidak ada file, atau field tidak ikut terkirim.
        if ($file === null || ! $file instanceof UploadedFile) {
            $hasil['error'] = $wajib ? 'Pilih file bukti pembayaran terlebih dahulu.' : null;

            return $hasil;
        }

        $err = (int) $file->getError();

        if ($err === UPLOAD_ERR_NO_FILE) {
            $hasil['error'] = $wajib ? 'Pilih file bukti pembayaran terlebih dahulu.' : null;

            return $hasil;
        }

        if ($err !== UPLOAD_ERR_OK) {
            $hasil['error'] = $this->pesanUploadBukti($err);

            return $hasil;
        }

        if ($file->hasMoved()) {
            $hasil['error'] = 'File sudah diproses sebelumnya. Muat ulang halaman lalu coba lagi.';

            return $hasil;
        }

        // Ukuran maksimal 5 MB (lebih longgar dari foto karena PDF kuitansi
        // biasanya lebih besar).
        $maks = 5 * 1024 * 1024;
        $size = (int) $file->getSize();

        if ($size <= 0) {
            $hasil['error'] = 'File bukti pembayaran kosong (0 byte). Pilih file lain.';

            return $hasil;
        }

        if ($size > $maks) {
            $mb = round($size / 1048576, 1);
            $hasil['error'] = 'Ukuran file terlalu besar (' . $mb . ' MB). Maksimal 5 MB.';

            return $hasil;
        }

        // Jenis file diperiksa dari ISI file (finfo), bukan dari ekstensi.
        $mime  = (string) $file->getMimeType();
        $boleh = [
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'image/gif'       => 'gif',
            'image/bmp'       => 'bmp',
            'application/pdf' => 'pdf',
        ];

        if (! array_key_exists($mime, $boleh)) {
            $jenis = $mime !== '' ? $mime : 'tidak dikenal';

            $hasil['error'] = 'File bukti pembayaran tidak didukung (terdeteksi: ' . $jenis
                . '). Format yang diperbolehkan: JPG, JPEG, PNG, WEBP, GIF, BMP, atau PDF.';

            return $hasil;
        }

        $dir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'bukti_pembayaran';

        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            $hasil['error'] = 'Folder uploads/bukti_pembayaran gagal dibuat. Periksa izin folder public/uploads.';

            return $hasil;
        }

        if (! is_writable($dir)) {
            $hasil['error'] = 'Folder uploads/bukti_pembayaran tidak bisa ditulisi. Periksa izin folder.';

            return $hasil;
        }

        $namaAsli = trim($file->getClientName());

        if ($namaAsli === '') {
            $namaAsli = 'bukti.' . $boleh[$mime];
        }

        $nama = 'bukti_' . ($serviceId > 0 ? $serviceId . '_' : '')
            . time() . '_' . bin2hex(random_bytes(3)) . '.' . $boleh[$mime];

        try {
            $file->move($dir, $nama, true);
        } catch (\Throwable $e) {
            log_message('error', 'Upload bukti pembayaran gagal: ' . $e->getMessage());
            $hasil['error'] = 'File bukti pembayaran gagal disimpan. Coba lagi.';

            return $hasil;
        }

        if (! is_file($dir . DIRECTORY_SEPARATOR . $nama)) {
            $hasil['error'] = 'File gagal disimpan ke uploads/bukti_pembayaran. Periksa izin folder.';

            return $hasil;
        }

        $hasil['nama']      = $nama;
        $hasil['nama_asli'] = mb_substr($namaAsli, 0, 255);
        $hasil['mime']      = $mime;
        $hasil['ukuran']    = $size;

        return $hasil;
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
