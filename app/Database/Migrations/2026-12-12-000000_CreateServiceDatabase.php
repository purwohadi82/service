<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Membuat seluruh tabel database aplikasi Monitoring Service Kendaraan,
 * agar instalasi baru cukup menjalankan `php spark migrate`
 * tanpa import `database/service.sql` secara manual.
 *
 * Data awal (akun demo, bengkel, sparepart, kendaraan) memakai Seeder:
 *   php spark db:seed
 *
 * Urutan file migration (penting):
 *   1. 2026-12-12-000000_CreateServiceDatabase  (file ini)
 *   2. 2026-12-12-221500_AddJenisKendaraanToSparepart
 *
 * Skema yang dibuat identik dengan `database/service.sql` (7 tabel):
 *   users, kendaraan, sparepart, bengkel, service, service_item, notifikasi
 *
 * Sifat idempoten (aman dijalankan berulang):
 *   - Tabel yang sudah ada TIDAK dibuat ulang (CREATE TABLE IF NOT EXISTS),
 *     jadi database yang sudah di-import dari service.sql tetap aman.
 *
 * Prasyarat: database harus sudah ada.
 *   - Lokal : CREATE DATABASE IF NOT EXISTS `service`; lalu `php spark migrate`
 *   - Hosting: buat database via cPanel, lalu `php spark migrate`
 *
 * Catatan: `down()` MENGHAPUS seluruh tabel beserta datanya —
 * jalankan hanya bila memang ingin mereset database.
 */
class CreateServiceDatabase extends Migration
{
    /**
     * Struktur 7 tabel aplikasi.
     */
    public function up()
    {
        $this->createUsers();
        $this->createKendaraan();
        $this->createSparepart();
        $this->createBengkel();
        $this->createService();
        $this->createServiceItem();
        $this->createNotifikasi();
    }

    /**
     * Hapus seluruh tabel (berurutan agar aman dari foreign key).
     */
    public function down()
    {
        $tables = [
            'notifikasi',
            'service_item',
            'service',
            'bengkel',
            'sparepart',
            'kendaraan',
            'users',
        ];

        foreach ($tables as $table) {
            if ($this->db->tableExists($table)) {
                $this->forge->dropTable($table, true, true);
            }
        }
    }

    // ------------------------------------------------------------------
    // STRUKTUR TABEL
    // ------------------------------------------------------------------

    /**
     * 1. Pengguna (login & daftar)
     */
    private function createUsers(): void
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'username'   => ['type' => 'VARCHAR', 'constraint' => 50],
            'password'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 100],
            'email'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'no_hp'      => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'role'       => [
                'type'       => 'ENUM',
                'constraint' => ['admin', 'user'],
                'default'    => 'user',
            ],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('username', false, true, 'uq_users_username');
        $this->forge->createTable('users', true, ['ENGINE' => 'InnoDB']);
    }

    /**
     * 2. Kendaraan milik user (roda 2 / roda 4)
     */
    private function createKendaraan(): void
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'    => ['type' => 'INT', 'unsigned' => true],
            'jenis'      => [
                'type'       => 'ENUM',
                'constraint' => ['roda2', 'roda4'],
                'default'    => 'roda2',
            ],
            'merk'       => ['type' => 'VARCHAR', 'constraint' => 50],
            'tipe'       => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'no_pol'     => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'tahun'      => ['type' => 'SMALLINT', 'null' => true],
            'warna'      => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'foto'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id', false, false, 'idx_kendaraan_user');
        $this->forge->addForeignKey(
            'user_id',
            'users',
            'id',
            'CASCADE',
            'CASCADE',
            'fk_kendaraan_user',
        );
        $this->forge->createTable('kendaraan', true, ['ENGINE' => 'InnoDB']);
    }

    /**
     * 3. Spare part
     *    harga/satuan/stok hanya dipakai sebagai harga awal di form input service.
     */
    private function createSparepart(): void
    {
        $this->forge->addField([
            'id'              => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'kode'            => ['type' => 'VARCHAR', 'constraint' => 30],
            'nama'            => ['type' => 'VARCHAR', 'constraint' => 120],
            'jenis_kendaraan' => [
                'type'       => 'ENUM',
                'constraint' => ['roda2', 'roda4', 'semua'],
                'default'    => 'semua',
            ],
            'harga'           => ['type' => 'DECIMAL', 'constraint' => [15, 2], 'default' => 0],
            'satuan'          => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'default' => 'pcs'],
            'stok'            => ['type' => 'INT', 'default' => 0],
            'foto'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'      => ['type' => 'DATETIME', 'null' => true],
            'updated_at'      => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('kode', false, true, 'uq_sparepart_kode');
        $this->forge->createTable('sparepart', true, ['ENGINE' => 'InnoDB']);
    }

    /**
     * 4. Bengkel kendaraan
     */
    private function createBengkel(): void
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'nama'       => ['type' => 'VARCHAR', 'constraint' => 120],
            'alamat'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'telepon'    => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'jam_buka'   => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'layanan'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'foto'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->createTable('bengkel', true, ['ENGINE' => 'InnoDB']);
    }

    /**
     * 5. Catatan service kendaraan
     */
    private function createService(): void
    {
        $this->forge->addField([
            'id'                   => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'              => ['type' => 'INT', 'unsigned' => true],
            'kendaraan_id'         => ['type' => 'INT', 'unsigned' => true],
            'bengkel_id'           => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'tanggal'              => ['type' => 'DATE'],
            'odometer'             => ['type' => 'INT', 'null' => true],
            'keluhan'              => ['type' => 'TEXT', 'null' => true],
            'teknisi'              => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'total_biaya'          => ['type' => 'DECIMAL', 'constraint' => [15, 2], 'default' => 0],
            'biaya_jasa'           => ['type' => 'DECIMAL', 'constraint' => [15, 2], 'default' => 0],
            'status'               => [
                'type'       => 'ENUM',
                'constraint' => ['dijadwalkan', 'diproses', 'selesai'],
                'default'    => 'selesai',
            ],
            'catatan'              => ['type' => 'TEXT', 'null' => true],
            'next_service_date'    => ['type' => 'DATE', 'null' => true],
            'next_service_odometer' => ['type' => 'INT', 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id', false, false, 'idx_service_user');
        $this->forge->addKey('kendaraan_id', false, false, 'idx_service_kendaraan');
        $this->forge->addKey('bengkel_id', false, false, 'idx_service_bengkel');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE', 'fk_service_user');
        $this->forge->addForeignKey('kendaraan_id', 'kendaraan', 'id', 'CASCADE', 'CASCADE', 'fk_service_kendaraan');
        // Catatan: argumen ke-4 = ON UPDATE, ke-5 = ON DELETE
        // (sesuai service.sql: ON DELETE SET NULL ON UPDATE CASCADE)
        $this->forge->addForeignKey('bengkel_id', 'bengkel', 'id', 'CASCADE', 'SET NULL', 'fk_service_bengkel');
        $this->forge->createTable('service', true, ['ENGINE' => 'InnoDB']);
    }

    /**
     * 6. Rincian spare part per service
     */
    private function createServiceItem(): void
    {
        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'service_id'   => ['type' => 'INT', 'unsigned' => true],
            'sparepart_id' => ['type' => 'INT', 'unsigned' => true, 'null' => true],
            'nama'         => ['type' => 'VARCHAR', 'constraint' => 120],
            'qty'          => ['type' => 'INT', 'default' => 1],
            'harga_satuan' => ['type' => 'DECIMAL', 'constraint' => [15, 2], 'default' => 0],
            'subtotal'     => ['type' => 'DECIMAL', 'constraint' => [15, 2], 'default' => 0],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('service_id', false, false, 'idx_item_service');
        $this->forge->addForeignKey('service_id', 'service', 'id', 'CASCADE', 'CASCADE', 'fk_item_service');
        // ON UPDATE CASCADE, ON DELETE SET NULL (sesuai service.sql)
        $this->forge->addForeignKey('sparepart_id', 'sparepart', 'id', 'CASCADE', 'SET NULL', 'fk_item_sparepart');
        $this->forge->createTable('service_item', true, ['ENGINE' => 'InnoDB']);
    }

    /**
     * 7. Setting notifikasi / pengingat service berikutnya (per kendaraan)
     */
    private function createNotifikasi(): void
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'       => ['type' => 'INT', 'unsigned' => true],
            'kendaraan_id'  => ['type' => 'INT', 'unsigned' => true],
            'aktif'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sebelum_hari'  => ['type' => 'INT', 'default' => 7],
            'interval_hari' => ['type' => 'INT', 'default' => 180],
            'jam_pengingat' => ['type' => 'TIME', 'default' => '08:00:00'],
            'kanal'         => [
                'type'       => 'ENUM',
                'constraint' => ['app', 'email', 'wa'],
                'default'    => 'app',
            ],
            'tujuan'        => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('kendaraan_id', false, true, 'uq_notifikasi_kendaraan');
        $this->forge->addKey('user_id', false, false, 'idx_notifikasi_user');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE', 'fk_notif_user');
        $this->forge->addForeignKey('kendaraan_id', 'kendaraan', 'id', 'CASCADE', 'CASCADE', 'fk_notif_kendaraan');
        $this->forge->createTable('notifikasi', true, ['ENGINE' => 'InnoDB']);
    }
}
