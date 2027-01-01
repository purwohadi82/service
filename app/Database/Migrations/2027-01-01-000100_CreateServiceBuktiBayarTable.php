<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Membuat tabel `service_bukti_bayar` (lampiran bukti pembayaran).
 *
 * Satu catatan service boleh menyimpan banyak bukti: foto transfer,
 * struk cetak, kuitansi PDF, dst. File-nya berada di
 * `public/uploads/bukti_pembayaran/`, di database hanya nama filenya.
 *
 * Idempoten: tabel yang sudah ada TIDAK dibuat ulang, sehingga database
 * yang sudah di-import dari `database/service.sql` tetap aman.
 *
 * Jalankan dengan: php spark migrate
 */
class CreateServiceBuktiBayarTable extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('service_bukti_bayar')) {
            return;
        }

        $this->forge->addField([
            'id'         => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'service_id' => ['type' => 'INT', 'unsigned' => true],
            'user_id'    => ['type' => 'INT', 'unsigned' => true],
            'nama_file'  => ['type' => 'VARCHAR', 'constraint' => 255],
            'nama_asli'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'mime_type'  => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'ukuran'     => ['type' => 'INT', 'unsigned' => true, 'default' => 0],
            'keterangan' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('service_id', false, false, 'idx_service_bukti_service');
        $this->forge->addKey('user_id', false, false, 'idx_service_bukti_user');
        $this->forge->addForeignKey('service_id', 'service', 'id', 'CASCADE', 'CASCADE', 'fk_service_bukti_service');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE', 'fk_service_bukti_user');
        $this->forge->createTable('service_bukti_bayar', true, ['ENGINE' => 'InnoDB']);
    }

    public function down()
    {
        if ($this->db->tableExists('service_bukti_bayar')) {
            $this->forge->dropTable('service_bukti_bayar', true, true);
        }
    }
}
