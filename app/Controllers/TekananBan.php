<?php

namespace App\Controllers;

use App\Models\KendaraanModel;
use App\Models\TekananBanModel;

/**
 * Input tekanan ban kendaraan & monitoring riwayat tekanan ban.
 */
class TekananBan extends BaseController
{
    private TekananBanModel $tekananBanModel;
    private KendaraanModel $kendaraanModel;

    public function __construct()
    {
        $this->tekananBanModel = new TekananBanModel();
        $this->kendaraanModel  = new KendaraanModel();
    }

    /**
     * Halaman monitoring daftar tekanan ban yang sudah dilakukan.
     */
    public function index()
    {
        $userId = user_id();

        $filter = [
            'q'        => trim((string) $this->request->getGet('q')),
            'kendaraan'=> (int) $this->request->getGet('kendaraan'),
            'bulan'    => (string) $this->request->getGet('bulan'),
        ];

        $rows = $this->tekananBanModel->monitoring($userId, $filter);

        $totalTekanan = 0.0;
        foreach ($rows as $r) {
            $totalTekanan += (float) $r->tekanan;
        }
        $rataRata = count($rows) > 0 ? $totalTekanan / count($rows) : 0.0;

        return $this->renderPage('tekanan_ban/index', [
            'title'      => 'Monitoring Tekanan Ban',
            'rows'       => $rows,
            'filter'     => $filter,
            'kendaraan'  => $this->kendaraanModel->milikUser($userId),
            'rataRata'   => $rataRata,
            'count'      => count($rows),
        ]);
    }

    /**
     * Form input tekanan ban kendaraan.
     */
    public function create()
    {
        $userId    = user_id();
        $kendaraan = $this->kendaraanModel->milikUser($userId);

        if ($kendaraan === []) {
            session()->setFlashdata('error', 'Tambahkan data kendaraan terlebih dahulu.');

            return redirect()->to(site_url('kendaraan/create'));
        }

        return $this->renderPage('tekanan_ban/create', [
            'title'    => 'Input Tekanan Ban',
            'kendaraan'=> $kendaraan,
        ]);
    }

    /**
     * Simpan data tekanan ban.
     */
    public function save()
    {
        $userId = user_id();

        $kendaraanId = (int) $this->request->getPost('kendaraan_id');
        $kendaraan   = $this->kendaraanModel->where('id', $kendaraanId)->where('user_id', $userId)->first();

        if ($kendaraan === null) {
            return redirect()->back()->withInput()->with('error', 'Kendaraan tidak ditemukan.');
        }

        if (! $this->validate([
            'kendaraan_id' => 'required|integer',
            'tanggal'      => 'required|valid_date',
            'tekanan'      => 'required|numeric|greater_than[0]',
            'keterangan'   => 'permit_empty|max_length[1000]',
        ], [
            'tanggal.valid_date' => 'Format tanggal tidak valid.',
        ])) {
            return redirect()->back()->withInput()->with('error', 'Periksa kembali form input tekanan ban.');
        }

        $data = [
            'user_id'       => $userId,
            'kendaraan_id' => $kendaraanId,
            'tanggal'      => $this->request->getPost('tanggal'),
            'tekanan'      => (float) $this->request->getPost('tekanan'),
            'keterangan'   => trim((string) ($this->request->getPost('keterangan') ?? '')) ?: null,
        ];

        $banId = $this->tekananBanModel->insert($data, true);

        if ($banId === false || $banId === null || (int) $banId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan data tekanan ban.');
        }

        session()->setFlashdata('success', 'Data tekanan ban berhasil disimpan.');

        return redirect()->to(site_url('tekanan_ban/detail/' . $banId));
    }

    /**
     * Detail satu data tekanan ban.
     */
    public function detail($id)
    {
        $row = $this->tekananBanModel
            ->select('tekanan_ban.*, k.merk, k.tipe, k.no_pol, k.jenis')
            ->join('kendaraan k', 'k.id = tekanan_ban.kendaraan_id')
            ->where('tekanan_ban.id', (int) $id)
            ->where('tekanan_ban.user_id', user_id())
            ->first();

        if ($row === null) {
            return redirect()->to(site_url('tekanan_ban'))->with('error', 'Data tekanan ban tidak ditemukan.');
        }

        return $this->renderPage('tekanan_ban/detail', [
            'title' => 'Detail Tekanan Ban',
            'row'   => $row,
        ]);
    }

    /**
     * Hapus data tekanan ban.
     */
    public function delete($id)
    {
        $row = $this->milik((int) $id);

        if ($row === null) {
            return redirect()->to(site_url('tekanan_ban'))->with('error', 'Data tekanan ban tidak ditemukan.');
        }

        $this->tekananBanModel->delete((int) $id);

        return redirect()->to(site_url('tekanan_ban'))->with('success', 'Data tekanan ban dihapus.');
    }

    /**
     * Data milik user.
     */
    private function milik(int $id): ?object
    {
        return $this->tekananBanModel->where('id', $id)->where('user_id', user_id())->first();
    }
}
