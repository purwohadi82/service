<?php

namespace App\Models;

use CodeIgniter\Model;

class TekananBanModel extends Model
{
    protected $table            = 'tekanan_ban';
    protected $primaryKey       = 'id';
    protected $allowedFields    = [
        'user_id', 'kendaraan_id', 'tanggal', 'tekanan',
        'tekanan_depan', 'tekanan_belakang',
        'tekanan_depan_kiri', 'tekanan_depan_kanan',
        'tekanan_belakang_kiri', 'tekanan_belakang_kanan',
        'tekanan_sebelumnya',
        'tekanan_sebelumnya_depan', 'tekanan_sebelumnya_belakang',
        'tekanan_sebelumnya_depan_kiri', 'tekanan_sebelumnya_depan_kanan',
        'tekanan_sebelumnya_belakang_kiri', 'tekanan_sebelumnya_belakang_kanan',
        'keterangan',
        'created_at', 'updated_at',
    ];
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $returnType       = 'object';

    protected $validationRules = [
        'kendaraan_id' => 'required|integer',
        'tanggal'      => 'required|valid_date',
        'tekanan'      => 'required|numeric',
    ];

    /**
     * Monitoring list (riwayat input tekanan ban) milik user dengan filter opsional.
     *
     * @param array{q?:string,kendaraan?:int,bulan?:string} $filter
     *
     * @return array<int, object>
     */
    public function monitoring(int $userId, array $filter = []): array
    {
        $builder = $this->builder();
        $builder->select('tekanan_ban.*, k.merk, k.tipe, k.no_pol, k.jenis')
            ->join('kendaraan k', 'k.id = tekanan_ban.kendaraan_id')
            ->where('tekanan_ban.user_id', $userId)
            ->orderBy('tekanan_ban.tanggal', 'DESC')
            ->orderBy('tekanan_ban.id', 'DESC');

        if (! empty($filter['q'])) {
            $q = $filter['q'];
            $builder->groupStart()
                ->like('k.merk', $q)
                ->like('k.tipe', $q)
                ->like('k.no_pol', $q)
                ->like('tekanan_ban.keterangan', $q)
                ->groupEnd();
        }

        if (! empty($filter['kendaraan'])) {
            $builder->where('tekanan_ban.kendaraan_id', (int) $filter['kendaraan']);
        }

        if (! empty($filter['bulan'])) {
            $first = strtotime($filter['bulan'] . '-01');
            $builder->where('tekanan_ban.tanggal >=', date('Y-m-t', $first))
                ->where('tekanan_ban.tanggal <', date('Y-m-t', strtotime('+1 month', $first)));
        }

        return $builder->get()->getResult();
    }
}
