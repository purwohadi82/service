<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tambah kolom soft delete pada tabel `service`.
 *
 *   deleted_at : waktu catatan service dihapus
 *   deleted_by : ID user yang menghapus catatan service
 *
 * Sebelumnya penghapusan memakai DELETE permanen. Sekarang menjadi
 * soft delete sehingga riwayat masih bisa diaudit:
 *   - daftar service hanya menampilkan data dengan
 *     deleted_at IS NULL DAN deleted_by IS NULL
 *   - data terhapus tidak ikut terhitung di dashboard
 *
 * Jalankan dengan: php spark migrate
 */
class AddSoftDeleteToService extends Migration
{
    public function up()
    {
        // Aman dijalankan walau kolom sudah ada
        // (mis. database sudah di-import dari database/service.sql
        //  atau database/alter_service_tekanan_29-12-2026.sql).
        if (! $this->db->fieldExists('deleted_at', 'service')) {
            $this->forge->addColumn('service', [
                'deleted_at' => [
                    'type'       => 'DATETIME',
                    'null'       => true,
                    'default'    => null,
                    'after'      => 'updated_at',
                ],
            ]);
        }

        if (! $this->db->fieldExists('deleted_by', 'service')) {
            $this->forge->addColumn('service', [
                'deleted_by' => [
                    'type'       => 'INT',
                    'unsigned'   => true,
                    'null'       => true,
                    'default'    => null,
                    'after'      => 'deleted_at',
                ],
            ]);
        }

        // Index pendukung filter daftar (hanya data aktif).
        if (! $this->adaIndex('service', 'idx_service_deleted')) {
            $this->db->query('ALTER TABLE `service` ADD KEY `idx_service_deleted` (`deleted_at`, `deleted_by`)');
        }
    }

    public function down()
    {
        if ($this->adaIndex('service', 'idx_service_deleted')) {
            $this->db->query('ALTER TABLE `service` DROP KEY `idx_service_deleted`');
        }

        foreach (['deleted_by', 'deleted_at'] as $column) {
            if ($this->db->fieldExists($column, 'service')) {
                $this->forge->dropColumn('service', $column);
            }
        }
    }

    /**
     * Cek keberadaan index pada sebuah tabel (MySQL 5.7 / 8.x).
     */
    private function adaIndex(string $table, string $index): bool
    {
        $query = $this->db->query(
            'SELECT COUNT(*) AS jml FROM information_schema.statistics'
            . ' WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$this->db->getDatabase(), $table, $index]
        );

        $row = $query->getRow();

        return $row !== null && (int) $row->jml > 0;
    }
}
