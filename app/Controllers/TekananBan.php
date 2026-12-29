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
     *
     * Jumlah input tekanan mengikuti jenis kendaraan:
     *   - roda 2 : tekanan_depan, tekanan_belakang                     (2 input)
     *   - roda 4 : tekanan_depan_kiri, tekanan_depan_kanan,
     *              tekanan_belakang_kiri, tekanan_belakang_kanan       (4 input)
     */
    public function save()
    {
        $userId = user_id();

        $kendaraanId = (int) $this->request->getPost('kendaraan_id');
        $kendaraan   = $this->kendaraanModel->where('id', $kendaraanId)->where('user_id', $userId)->first();

        if ($kendaraan === null) {
            return redirect()->back()->withInput()->with('error', 'Kendaraan tidak ditemukan.');
        }

        // Kolom tekanan yang wajib diisi sesuai jenis kendaraan.
        $isRoda4        = $kendaraan->jenis === 'roda4';
        $kolomTekanan   = $isRoda4
            ? ['tekanan_depan_kiri', 'tekanan_depan_kanan', 'tekanan_belakang_kiri', 'tekanan_belakang_kanan']
            : ['tekanan_depan', 'tekanan_belakang'];

        // Kolom tekanan SEBELUMNYA mengikuti jumlah roda yang sama,
        // tetapi bersifat OPSIONAL (boleh dikosongkan).
        $kolomSebelumnya = $isRoda4
            ? ['tekanan_sebelumnya_depan_kiri', 'tekanan_sebelumnya_depan_kanan',
               'tekanan_sebelumnya_belakang_kiri', 'tekanan_sebelumnya_belakang_kanan']
            : ['tekanan_sebelumnya_depan', 'tekanan_sebelumnya_belakang'];

        $rules = [
            'kendaraan_id' => 'required|integer',
            'tanggal'      => 'required|valid_date',
            'keterangan'   => 'permit_empty|max_length[1000]',
        ];
        // Catatan: pesan error CI4 harus berbentuk bertingkat
        // ['nama_field' => ['nama_rule' => 'pesan']] — bukan 'nama_field.nama_rule'.
        $messages = [
            'tanggal' => [
                'valid_date' => 'Format tanggal tidak valid.',
            ],
        ];

        foreach ($kolomTekanan as $kolom) {
            $rules[$kolom] = 'required|numeric|greater_than[0]';
            $messages[$kolom] = [
                'required'      => 'Tekanan ' . $this->labelTekanan($kolom) . ' wajib diisi.',
                'numeric'       => 'Tekanan ' . $this->labelTekanan($kolom) . ' harus berupa angka.',
                'greater_than'  => 'Tekanan ' . $this->labelTekanan($kolom) . ' harus lebih dari 0.',
            ];
        }

        foreach ($kolomSebelumnya as $kolom) {
            $rules[$kolom] = 'permit_empty|numeric|greater_than_equal_to[0]';
            $messages[$kolom] = [
                'numeric'                => 'Tekanan sebelumnya ' . $this->labelTekanan($kolom) . ' harus berupa angka.',
                'greater_than_equal_to'  => 'Tekanan sebelumnya ' . $this->labelTekanan($kolom) . ' tidak boleh minus.',
            ];
        }

        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('error', $this->pesanValidasi('Periksa kembali form input tekanan ban.'));
        }

        $data = [
            'user_id'      => $userId,
            'kendaraan_id' => $kendaraanId,
            'tanggal'      => $this->request->getPost('tanggal'),
            'keterangan'   => trim((string) ($this->request->getPost('keterangan') ?? '')) ?: null,
        ];

        // Isi kolom tekanan per roda + rata-ratanya pada kolom `tekanan`.
        $nilai = [];
        foreach ($kolomTekanan as $kolom) {
            $nilai[] = (float) $this->request->getPost($kolom);
            $data[$kolom] = (float) $this->request->getPost($kolom);
        }
        $data['tekanan'] = round(array_sum($nilai) / count($nilai), 1);

        // Tekanan sebelumnya per roda: diinput manual dan OPSIONAL.
        // Input yang disembunyikan (jenis kendaraan lain) tidak ikut
        // terkirim sehingga kolomnya tetap NULL.
        $nilaiSebelum = [];
        foreach ($kolomSebelumnya as $kolom) {
            $isi = trim((string) ($this->request->getPost($kolom) ?? ''));

            $data[$kolom] = $isi === '' ? null : (float) $isi;

            if ($isi !== '') {
                $nilaiSebelum[] = (float) $isi;
            }
        }

        // Kolom ringkas `tekanan_sebelumnya` = rata-rata yang terisi.
        $data['tekanan_sebelumnya'] = $nilaiSebelum === []
            ? null
            : round(array_sum($nilaiSebelum) / count($nilaiSebelum), 1);

        $banId = $this->tekananBanModel->insert($data, true);

        if ($banId === false || $banId === null || (int) $banId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan data tekanan ban.');
        }

        session()->setFlashdata('success', 'Data tekanan ban berhasil disimpan.');

        return redirect()->to(site_url('tekanan_ban/detail/' . $banId));
    }

    /**
     * Label kolom tekanan untuk pesan validasi.
     */
    private function labelTekanan(string $kolom): string
    {
        $label = [
            'tekanan_depan'         => 'ban depan',
            'tekanan_belakang'      => 'ban belakang',
            'tekanan_depan_kiri'    => 'ban depan kiri',
            'tekanan_depan_kanan'   => 'ban depan kanan',
            'tekanan_belakang_kiri' => 'ban belakang kiri',
            'tekanan_belakang_kanan'=> 'ban belakang kanan',
        ][$kolom] ?? null;

        if ($label !== null) {
            return $label;
        }

        // Kolom tekanan sebelumnya: buang prefiksnya lalu pakai label roda.
        $roda = str_starts_with($kolom, 'tekanan_sebelumnya_')
            ? substr($kolom, strlen('tekanan_sebelumnya_'))
            : $kolom;

        return [
            'depan'         => 'ban depan',
            'belakang'      => 'ban belakang',
            'depan_kiri'    => 'ban depan kiri',
            'depan_kanan'   => 'ban depan kanan',
            'belakang_kiri' => 'ban belakang kiri',
            'belakang_kanan'=> 'ban belakang kanan',
        ][$roda] ?? $roda;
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
