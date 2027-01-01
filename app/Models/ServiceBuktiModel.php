<?php

namespace App\Models;

use CodeIgniter\Model;

/**
 * Bukti pembayaran yang dilampirkan pada satu catatan service.
 *
 * File fisik disimpan di `public/uploads/bukti_pembayaran/`,
 * tabel ini hanya menyimpan nama file + metadata-nya.
 */
class ServiceBuktiModel extends Model
{
    protected $table            = 'service_bukti_bayar';
    protected $primaryKey       = 'id';
    protected $allowedFields    = [
        'service_id', 'user_id', 'nama_file', 'nama_asli',
        'mime_type', 'ukuran', 'keterangan',
        'created_at', 'updated_at',
    ];
    protected $useAutoIncrement = true;
    protected $useTimestamps    = true;
    protected $returnType       = 'object';

    protected $validationRules = [
        'service_id' => 'required|integer',
        'nama_file'  => 'required',
    ];

    /**
     * Daftar bukti pembayaran milik satu catatan service.
     *
     * Urut terbaru di bawah supaya penambahan terakhir mudah ditemukan.
     *
     * @return array<int, object>
     */
    public function forService(int $serviceId): array
    {
        return $this->where('service_id', $serviceId)
            ->orderBy('id', 'ASC')
            ->findAll();
    }
}
