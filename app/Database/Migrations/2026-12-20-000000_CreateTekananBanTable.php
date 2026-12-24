<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Membuat tabel `tekanan_ban` (input tekanan ban & riwayat monitoring).
 *
 * Idempoten: tabel yang sudah ada TIDAK dibuat ulang,
 * sehingga database yang sudah di-import dari `database/service.sql`
 * tetap aman.
 *
 * Jalankan dengan: php spark migrate
 */
class CreateTekananBanTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('tekanan_ban')) {
            return;
        }

        $this->forge->addField([
            'id'           => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'      => ['type' => 'INT', 'unsigned' => true],
            'kendaraan_id' => ['type' => 'INT', 'unsigned' => true],
            'tanggal'      => ['type' => 'DATE'],
            'tekanan'      => ['type' => 'DECIMAL', 'constraint' => [5, 1], 'default' => 0],
            'keterangan'   => ['type' => 'TEXT', 'null' => true],
            'created_at'   => ['type' => 'DATETIME', 'null' => true],
            'updated_at'   => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id', false, false, 'idx_tekanan_ban_user');
        $this->forge->addKey('kendaraan_id', false, false, 'idx_tekanan_ban_kendaraan');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE', 'fk_tekanan_ban_user');
        $this->forge->addForeignKey('kendaraan_id', 'kendaraan', 'id', 'CASCADE', 'CASCADE', 'fk_tekanan_ban_kendaraan');
        $this->forge->createTable('tekanan_ban', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        if ($this->db->tableExists('tekanan_ban')) {
            $this->forge->dropTable('tekanan_ban', true, true);
        }
    }
}
