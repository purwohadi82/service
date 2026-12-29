<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tambah kolom tekanan sebelumnya PER RODA pada tabel `tekanan_ban`.
 *
 * Sebelumnya hanya ada satu kolom `tekanan_sebelumnya` (nilai tunggal).
 * Sekarang input menyesuaikan jumlah roda kendaraan — meniru struktur
 * kolom tekanan sekarang:
 *   - roda 2 : tekanan_sebelumnya_depan, tekanan_sebelumnya_belakang
 *   - roda 4 : tekanan_sebelumnya_depan_kiri,  tekanan_sebelumnya_depan_kanan,
 *              tekanan_sebelumnya_belakang_kiri, tekanan_sebelumnya_belakang_kanan
 *
 * Kolom `tekanan_sebelumnya` TIDAK dihapus — nilainya sekarang otomatis
 * diisi RATA-RATA seluruh tekanan sebelumnya yang terisi pada catatan
 * tersebut (pola yang sama seperti kolom `tekanan`), sehingga daftar &
 * tampilan ringkas tetap berfungsi.
 *
 * Semua kolom baru NULLABLE karena tekanan sebelumnya OPSIONAL.
 *
 * Jalankan dengan: php spark migrate
 */
class AddTekananSebelumnyaPerRodaToTekananBan extends Migration
{
    /**
     * Urutan kolom: [nama kolom, posisi setelah kolom apa].
     */
    private const COLUMNS = [
        ['tekanan_sebelumnya_depan', 'tekanan_sebelumnya'],
        ['tekanan_sebelumnya_belakang', 'tekanan_sebelumnya_depan'],
        ['tekanan_sebelumnya_depan_kiri', 'tekanan_sebelumnya_belakang'],
        ['tekanan_sebelumnya_depan_kanan', 'tekanan_sebelumnya_depan_kiri'],
        ['tekanan_sebelumnya_belakang_kiri', 'tekanan_sebelumnya_depan_kanan'],
        ['tekanan_sebelumnya_belakang_kanan', 'tekanan_sebelumnya_belakang_kiri'],
    ];

    public function up()
    {
        foreach (self::COLUMNS as [$column, $after]) {
            // Aman dijalankan walau kolom sudah ada.
            if ($this->db->fieldExists($column, 'tekanan_ban')) {
                continue;
            }

            // Posisi `after` juga harus benar-benar ada.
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
        foreach (array_reverse(self::COLUMNS) as [$column]) {
            if ($this->db->fieldExists($column, 'tekanan_ban')) {
                $this->forge->dropColumn('tekanan_ban', $column);
            }
        }
    }
}
