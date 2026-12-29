<?php

namespace App\Controllers;

use App\Models\SparepartModel;

/**
 * Manajemen spare part (kode, nama, jenis kendaraan, foto).
 * Harga, satuan & stok tidak diedit di halaman ini — hanya dipakai
 * sebagai data pendukung pada halaman input service.
 */
class Sparepart extends BaseController
{
    private SparepartModel $model;

    public function __construct()
    {
        $this->model = new SparepartModel();
    }

    public function index()
    {
        $q = trim((string) $this->request->getGet('q'));

        $builder = $this->model->builder();
        $builder->orderBy('kode', 'ASC');

        if ($q !== '') {
            // Pencarian: kode, nama, atau jenis kendaraan
            // (mis. "roda 2", "roda4", "semua")
            $jenisCari = [
                'roda 2'  => 'roda2',
                'roda2'   => 'roda2',
                'roda 4'  => 'roda4',
                'roda4'   => 'roda4',
                'semua'   => 'semua',
            ][strtolower($q)] ?? null;

            $builder->groupStart()
                ->like('kode', $q)
                ->orLike('nama', $q)
                ->orWhere('jenis_kendaraan', $jenisCari ?? $q)
                ->groupEnd();
        }

        $rows = $builder->get()->getResult();

        return $this->renderPage('sparepart/index', [
            'title' => 'Spare Part',
            'rows'  => $rows,
            'q'     => $q,
            'total' => count($rows),
        ]);
    }

    public function create()
    {
        // Kode otomatis berikutnya
        $last = $this->model->selectMax('kode')->get()->getRow();
        $next = 'SP-' . str_pad((string) (((int) preg_replace('/\D/', '', (string) ($last->kode ?? ''))) + 1), 4, '0', STR_PAD_LEFT);

        return $this->renderPage('sparepart/form', [
            'title' => 'Tambah Spare Part',
            'row'   => null,
            'nextCode' => $next,
        ]);
    }

    public function edit($id)
    {
        $row = $this->model->find((int) $id);

        if ($row === null) {
            return redirect()->to(site_url('sparepart'))->with('error', 'Spare part tidak ditemukan.');
        }

        return $this->renderPage('sparepart/form', [
            'title'     => 'Ubah Spare Part',
            'row'       => $row,
            'nextCode'  => $row->kode,
        ]);
    }

    public function save()
    {
        $id  = (int) $this->request->getPost('id');
        $row = $id > 0 ? $this->model->find($id) : null;

        if ($id > 0 && $row === null) {
            return redirect()->to(site_url('sparepart'))->with('error', 'Spare part tidak ditemukan.');
        }

        $rules = [
            'kode'            => 'required|max_length[30]',
            'nama'            => 'required|max_length[120]',
            'jenis_kendaraan' => 'required|in_list[roda2,roda4,semua]',
            // File foto diperiksa di simpan_foto() agar pesan error spesifik.
        ];

        // Cek keunikan kode (kecuali saat edit sendiri)
        $kode = trim((string) $this->request->getPost('kode'));
        $dup  = $this->model->where('kode', $kode)->where('id !=', $id)->first();
        if ($dup !== null) {
            return redirect()->back()->withInput()->with('error', 'Kode spare part sudah dipakai.');
        }

        if (! $this->validate($rules)) {
            $pesan = implode(' ', array_unique($this->validator->getErrors()));

            return redirect()->back()->withInput()->with(
                'error',
                trim('Periksa kembali data spare part. ' . $pesan)
            );
        }

        $fotoBaru = simpan_foto($this->request->getFile('foto'), 'sparepart', $id);
        if ($fotoBaru['error'] !== null) {
            return redirect()->back()->withInput()->with('error', $fotoBaru['error']);
        }

        $data = [
            'kode'            => $kode,
            'nama'            => trim((string) $this->request->getPost('nama')),
            'jenis_kendaraan' => (string) $this->request->getPost('jenis_kendaraan'),
        ];

        if ($fotoBaru['nama'] !== null) {
            $data['foto'] = $fotoBaru['nama'];
            hapus_foto($row->foto ?? null, 'sparepart');
        }

        if ($id > 0) {
            // Sertakan id agar placeholder {id} pada aturan is_unique terisi,
            // sehingga kode sendiri tidak dianggap duplikat saat edit.
            // Field `id` tidak ada di allowedFields, jadi tidak ikut ter-update.
            $data['id'] = $id;

            if (! $this->model->update($id, $data)) {
                return redirect()->back()->withInput()->with('error', 'Gagal menyimpan data spare part.');
            }

            session()->setFlashdata('success', 'Spare part berhasil diperbarui.');
        } else {
            if (! $this->model->insert($data)) {
                return redirect()->back()->withInput()->with('error', 'Gagal menyimpan data spare part.');
            }

            session()->setFlashdata('success', 'Spare part berhasil ditambahkan.');
        }

        return redirect()->to(site_url('sparepart'));
    }

    public function delete($id)
    {
        $row = $this->model->find((int) $id);

        if ($row === null) {
            return redirect()->to(site_url('sparepart'))->with('error', 'Spare part tidak ditemukan.');
        }

        hapus_foto($row->foto, 'sparepart');
        $this->model->delete((int) $id);

        return redirect()->to(site_url('sparepart'))->with('success', 'Spare part dihapus.');
    }
}
