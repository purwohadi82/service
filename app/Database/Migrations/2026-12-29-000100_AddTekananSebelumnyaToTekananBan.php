<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tambah kolom `tekanan_sebelumnya` pada tabel `tekanan_ban`.
 *
 * Nilainya DIINPUT MANUAL oleh user dan bersifat OPSIONAL
 * (boleh dikosongkan). Dipakai untuk membandingkan tekanan ban
 * pada pemeriksaan sebelumnya dengan tekanan sekarang.
 *
 * Nullable karena hanya sebagian catatan yang mengisinya.
 *
 * Jalankan dengan: php spark migrate
 */
class AddTekananSebelumnyaToTekananBan extends Migration
{
    public function up()
    {
        // Aman dijalankan walau kolom sudah ada
        // (mis. database sudah di-import dari database/service.sql
        //  atau database/alter_service_tekanan_29-12-2026.sql).
        if ($this->db->fieldExists('tekanan_sebelumnya', 'tekanan_ban')) {
            return;
        }

        $after = $this->db->fieldExists('tekanan_belakang_kanan', 'tekanan_ban')
            ? 'tekanan_belakang_kanan'
            : 'tekanan';

        $this->forge->addColumn('tekanan_ban', [
            'tekanan_sebelumnya' => [
                'type'       => 'DECIMAL',
                'constraint' => [5, 1],
                'null'       => true,
                'default'    => null,
                'after'      => $after,
            ],
        ]);
    }

    public function down()
    {
        if ($this->db->fieldExists('tekanan_sebelumnya', 'tekanan_ban')) {
            $this->forge->dropColumn('tekanan_ban', 'tekanan_sebelumnya');
        }
    }
}
