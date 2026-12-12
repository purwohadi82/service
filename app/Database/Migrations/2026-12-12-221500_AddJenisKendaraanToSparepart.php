<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tambah kolom `jenis_kendaraan` pada tabel `sparepart`.
 *
 * Pilihan nilai:
 *   - roda2 : khusus kendaraan roda 2
 *   - roda4 : khusus kendaraan roda 4
 *   - semua : semua jenis kendaraan (default)
 *
 * Catatan: kolom `harga`, `satuan`, `stok` TIDAK dihapus — hanya tidak
 * diedit lewat halaman spare part, dan tetap dipakai sebagai harga awal
 * pada form input service.
 *
 * Jalankan dengan: php spark migrate
 */
class AddJenisKendaraanToSparepart extends Migration
{
    public function up()
    {
        // Aman dijalankan walau kolom sudah ada
        // (mis. database sudah di-import dari database/service.sql).
        if (! $this->db->fieldExists('jenis_kendaraan', 'sparepart')) {
            $this->forge->addColumn('sparepart', [
                'jenis_kendaraan' => [
                    'type'       => 'ENUM',
                    'constraint' => ['roda2', 'roda4', 'semua'],
                    'default'    => 'semua',
                    'null'       => false,
                    'after'      => 'nama',
                ],
            ]);
        }

        // Penyesuaian data awal (idempoten): sparepart khusus roda 2
        // sesuai data seed pada database/service.sql.
        $this->db->query(
            "UPDATE `sparepart` SET `jenis_kendaraan` = 'roda2'"
            . " WHERE `kode` IN ('SP-0003', 'SP-0005', 'SP-0008')"
        );
    }

    public function down()
    {
        if ($this->db->fieldExists('jenis_kendaraan', 'sparepart')) {
            $this->forge->dropColumn('sparepart', 'jenis_kendaraan');
        }
    }
}
