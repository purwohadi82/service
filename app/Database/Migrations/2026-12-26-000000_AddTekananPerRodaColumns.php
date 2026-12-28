<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tambah kolom tekanan ban PER RODA pada tabel `tekanan_ban`.
 *
 * Sebelumnya hanya ada satu kolom `tekanan` (nilai tunggal).
 * Sekarang form input menyesuaikan jumlah roda kendaraan:
 *   - roda 2 : tekanan_depan, tekanan_belakang                     (2 input)
 *   - roda 4 : tekanan_depan_kiri, tekanan_depan_kanan,
 *              tekanan_belakang_kiri, tekanan_belakang_kanan       (4 input)
 *
 * Kolom `tekanan` TIDAK dihapus — nilainya sekarang otomatis diisi
 * rata-rata seluruh ban pada catatan tersebut, sehingga riwayat lama
 * tetap tampil dan halaman monitoring tidak perlu berubah.
 *
 * Semua kolom baru bersifat NULLABLE karena hanya sebagian yang terisi
 * (roda 2 mengisi 2 kolom, roda 4 mengisi 4 kolom).
 *
 * Jalankan dengan: php spark migrate
 */
class AddTekananPerRodaColumns extends Migration
{
    /**
     * Urutan kolom: [nama kolom, posisi setelah kolom apa].
     */
    private const COLUMNS = [
        'tekanan_depan'         => 'tekanan',
        'tekanan_belakang'      => 'tekanan_depan',
        'tekanan_depan_kiri'    => 'tekanan_belakang',
        'tekanan_depan_kanan'   => 'tekanan_depan_kiri',
        'tekanan_belakang_kiri' => 'tekanan_depan_kanan',
        'tekanan_belakang_kanan' => 'tekanan_belakang_kiri',
    ];

    public function up()
    {
        // Aman dijalankan walau kolom sudah ada
        // (mis. database sudah di-import dari database/service.sql).
        foreach (self::COLUMNS as $column => $after) {
            if ($this->db->fieldExists($column, 'tekanan_ban')) {
                continue;
            }

            // Fallback bila kolom acuan tidak ada agar addColumn tidak gagal.
            if (! $this->db->fieldExists($after, 'tekanan_ban')) {
                $after = 'tekanan';
            }

            $this->forge->addColumn('tekanan_ban', [
                $column => [
                    'type'       => 'DECIMAL',
                    'constraint' => [5, 1],
                    'null'       => true,
                    'default'    => null,
                    'after'      => $after,
                ],
            ]);
        }
    }

    public function down()
    {
        foreach (array_reverse(array_keys(self::COLUMNS)) as $column) {
            if ($this->db->fieldExists($column, 'tekanan_ban')) {
                $this->forge->dropColumn('tekanan_ban', $column);
            }
        }
    }
}
