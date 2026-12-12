<?php

namespace App\Models;

use CodeIgniter\Model;

class SparepartModel extends Model
{
    protected $table            = 'sparepart';
    protected $primaryKey       = 'id';
    protected $allowedFields    = ['kode', 'nama', 'jenis_kendaraan', 'foto', 'created_at', 'updated_at'];
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $returnType       = 'object';

    protected $validationRules = [
        // `id` wajib punya aturan agar placeholder {id} pada is_unique bisa terisi saat edit
        'id'              => 'permit_empty|integer',
        'kode'            => 'required|max_length[30]|is_unique[sparepart.kode,id,{id}]',
        'nama'            => 'required|max_length[120]',
        'jenis_kendaraan' => 'required|in_list[roda2,roda4,semua]',
    ];

    protected $validationMessages = [
        'kode' => [
            'is_unique' => 'Kode spare part sudah dipakai.',
        ],
        'jenis_kendaraan' => [
            'in_list' => 'Jenis kendaraan tidak valid.',
        ],
    ];
}
