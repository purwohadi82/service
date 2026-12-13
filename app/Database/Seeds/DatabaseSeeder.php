<?php

namespace App\Database\Seeds;

use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\Seeder;

/**
 * Data awal aplikasi Monitoring Service Kendaraan
 * (identik dengan bagian DATA AWAL pada `database/service.sql`).
 *
 * Jalankan setelah migration:
 *   php spark migrate
 *   php spark db:seed
 *
 * Seeder ini IDEMPOTEN — tiap tabel hanya diisi bila masih kosong,
 * sehingga aman dijalankan berulang tanpa menimpa data yang sudah ada.
 *
 * Data yang diisi:
 *   users      : akun demo admin/admin123 dan bengkel/bengkel123
 *   bengkel    : 2 bengkel contoh
 *   sparepart  : 8 spare part (roda 2 / roda 4 / semua)
 *   kendaraan  : 2 kendaraan milik akun admin
 */
class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->seedUsers();
        $this->seedBengkel();
        $this->seedSparepart();
        $this->seedKendaraan();
    }

    /**
     * 1. Pengguna (login & daftar) — password memakai hash dari service.sql.
     */
    private function seedUsers(): void
    {
        if ($this->skipIfFilled('users')) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        $this->db->table('users')->insertBatch([
            [
                'id'         => 1,
                'username'   => 'admin',
                'password'   => '$2y$10$aRmns7MPHfbzC.zF18bV6OnG7OazHNOkztJR6heNKfK5gupX8kq9C',
                'nama'       => 'Administrator',
                'email'      => 'admin@service.local',
                'no_hp'      => '081234567890',
                'role'       => 'admin',
                'created_at' => $now,
            ],
            [
                'id'         => 2,
                'username'   => 'bengkel',
                'password'   => '$2y$10$Q5ucz2XqCr9dRMdy.N8B0OyYyEanW3Sa84O6tj.Z14Ea8./FrTeCa',
                'nama'       => 'Bengkel Saya',
                'email'      => 'bengkel@service.local',
                'no_hp'      => '089876543210',
                'role'       => 'user',
                'created_at' => $now,
            ],
        ]);

        $this->report('users', 2);
    }

    /**
     * 2. Bengkel kendaraan.
     */
    private function seedBengkel(): void
    {
        if ($this->skipIfFilled('bengkel')) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        $this->db->table('bengkel')->insertBatch([
            [
                'id'         => 1,
                'nama'       => 'Bengkel Jaya Motor',
                'alamat'     => 'Jl. Merdeka No. 12, Jakarta',
                'telepon'    => '021-5551234',
                'jam_buka'   => 'Senin - Sabtu (08.00 - 17.00)',
                'layanan'    => 'Servis rutin, ganti oli, ban, rem, cvt',
                'created_at' => $now,
            ],
            [
                'id'         => 2,
                'nama'       => 'Bengkel Auto Prima',
                'alamat'     => 'Jl. Sudirman No. 45, Bekasi',
                'telepon'    => '021-8899001',
                'jam_buka'   => 'Senin - Minggu (09.00 - 20.00)',
                'layanan'    => 'Servis besar, body repair, kelistrikan, AC',
                'created_at' => $now,
            ],
        ]);

        $this->report('bengkel', 2);
    }

    /**
     * 3. Spare part — kolom jenis_kendaraan menentukan
     *    apakah item tampil saat input service roda 2 / roda 4.
     */
    private function seedSparepart(): void
    {
        if ($this->skipIfFilled('sparepart')) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        $this->db->table('sparepart')->insertBatch([
            ['id' => 1, 'kode' => 'SP-0001', 'nama' => 'Oli Mesin 10W-40 1L', 'jenis_kendaraan' => 'semua', 'harga' => 65000, 'satuan' => 'liter', 'stok' => 50, 'created_at' => $now],
            ['id' => 2, 'kode' => 'SP-0002', 'nama' => 'Filter Oli', 'jenis_kendaraan' => 'semua', 'harga' => 35000, 'satuan' => 'pcs', 'stok' => 40, 'created_at' => $now],
            ['id' => 3, 'kode' => 'SP-0003', 'nama' => 'Busi Iridium', 'jenis_kendaraan' => 'roda2', 'harga' => 85000, 'satuan' => 'pcs', 'stok' => 30, 'created_at' => $now],
            ['id' => 4, 'kode' => 'SP-0004', 'nama' => 'Kampas Rem Depan', 'jenis_kendaraan' => 'semua', 'harga' => 150000, 'satuan' => 'pcs', 'stok' => 25, 'created_at' => $now],
            ['id' => 5, 'kode' => 'SP-0005', 'nama' => 'Ban Depan 80/90-14', 'jenis_kendaraan' => 'roda2', 'harga' => 220000, 'satuan' => 'pcs', 'stok' => 15, 'created_at' => $now],
            ['id' => 6, 'kode' => 'SP-0006', 'nama' => 'Aki Kering 12V', 'jenis_kendaraan' => 'semua', 'harga' => 450000, 'satuan' => 'pcs', 'stok' => 10, 'created_at' => $now],
            ['id' => 7, 'kode' => 'SP-0007', 'nama' => 'Filter Udara', 'jenis_kendaraan' => 'semua', 'harga' => 55000, 'satuan' => 'pcs', 'stok' => 20, 'created_at' => $now],
            ['id' => 8, 'kode' => 'SP-0008', 'nama' => 'V-Belt CVT', 'jenis_kendaraan' => 'roda2', 'harga' => 175000, 'satuan' => 'pcs', 'stok' => 18, 'created_at' => $now],
        ]);

        $this->report('sparepart', 8);
    }

    /**
     * 4. Kendaraan milik akun admin (user_id = 1).
     */
    private function seedKendaraan(): void
    {
        if ($this->skipIfFilled('kendaraan')) {
            return;
        }

        if ($this->db->table('users')->where('id', 1)->countAllResults() === 0) {
            $this->message('kendaraan: dilewati — user id 1 belum ada', 'yellow');

            return;
        }

        $now = date('Y-m-d H:i:s');

        $this->db->table('kendaraan')->insertBatch([
            ['id' => 1, 'user_id' => 1, 'jenis' => 'roda2', 'merk' => 'Honda', 'tipe' => 'Vario 160', 'no_pol' => 'B 1234 ABC', 'tahun' => 2023, 'warna' => 'Putih', 'created_at' => $now],
            ['id' => 2, 'user_id' => 1, 'jenis' => 'roda4', 'merk' => 'Toyota', 'tipe' => 'Avanza 1.3 G', 'no_pol' => 'B 5678 XYZ', 'tahun' => 2021, 'warna' => 'Silver', 'created_at' => $now],
        ]);

        $this->report('kendaraan', 2);
    }

    /**
     * @return bool true bila tabel sudah terisi (melewati insert).
     */
    private function skipIfFilled(string $table): bool
    {
        if ($this->db->table($table)->countAll() > 0) {
            $this->message($table . ': dilewati (sudah ada data)', 'yellow');

            return true;
        }

        return false;
    }

    private function report(string $table, int $rows): void
    {
        $this->message($table . ': ' . $rows . ' baris disisipkan', 'green');
    }

    private function message(string $text, string $color): void
    {
        if (is_cli() && ! $this->silent) {
            CLI::write('  ' . $text, $color);
        }
    }
}
