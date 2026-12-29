<?php

/**
 * Helper khusus aplikasi Monitoring Service Kendaraan
 */

if (! function_exists('rupiah')) {
    /**
     * Format rupiah: 150000 -> Rp 150.000
     */
    function rupiah($angka): string
    {
        return 'Rp ' . number_format((float) $angka, 0, ',', '.');
    }
}

if (! function_exists('jenis_kendaraan_label')) {
    /**
     * Label jenis kendaraan: roda2 -> Roda 2, roda4 -> Roda 4.
     */
    function jenis_kendaraan_label(?string $jenis): string
    {
        return match ($jenis) {
            'roda2' => 'Roda 2',
            'roda4' => 'Roda 4',
            default => 'Semua Kendaraan',
        };
    }
}

if (! function_exists('badge_jenis_kendaraan')) {
    /**
     * Badge HTML untuk jenis kendaraan (kendaraan & spare part).
     */
    function badge_jenis_kendaraan(?string $jenis): string
    {
        $kelas = $jenis === 'roda4'
            ? 'bg-warning text-dark'
            : ($jenis === 'roda2' ? 'bg-info text-dark' : 'bg-light text-dark border');

        return '<span class="badge ' . $kelas . '">' . jenis_kendaraan_label($jenis) . '</span>';
    }
}

if (! function_exists('tanggal_id')) {
    /**
     * Format tanggal Indonesia: 2026-11-16 -> 16 Nov 2026
     * Tambahkan $jam = true untuk menampilkan jam.
     */
    function tanggal_id(?string $tanggal, bool $jam = false): string
    {
        if ($tanggal === null || $tanggal === '') {
            return '-';
        }

        $ts    = strtotime($tanggal);
        $bulan = [
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
        ];

        $hasil = date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);

        if ($jam) {
            $hasil .= ', ' . date('H.i', $ts);
        }

        return $hasil;
    }
}

if (! function_exists('user_id')) {
    /**
     * ID user yang sedang login.
     */
    function user_id(): ?int
    {
        $id = session()->get('user_id');

        return $id !== null ? (int) $id : null;
    }
}

if (! function_exists('badge_status')) {
    /**
     * Badge HTML untuk status service.
     */
    function badge_status(string $status): string
    {
        $map = [
            'selesai'    => ['bg-success', 'Selesai'],
            'diproses'   => ['bg-warning text-dark', 'Diproses'],
            'dijadwalkan'=> ['bg-info text-dark', 'Dijadwalkan'],
        ];

        [$class, $label] = $map[$status] ?? ['bg-secondary', ucfirst($status)];

        return '<span class="badge ' . $class . '">' . $label . '</span>';
    }
}

if (! function_exists('status_jatuh_tempo')) {
    /**
     * Status pengingat service berikutnya berdasarkan tanggal jatuh tempo.
     *
     * @return array{label:string,class:string}|null null jika belum ada jadwal
     */
    function status_jatuh_tempo(?string $jatuhTempo): ?array
    {
        if ($jatuhTempo === null || $jatuhTempo === '') {
            return null;
        }

        $today  = new DateTime('today');
        $target = new DateTime($jatuhTempo);
        $diff   = (int) $today->diff($target)->format('%r%a'); // negatif = lewat

        if ($diff < 0) {
            return ['label' => 'Terlambat ' . abs($diff) . ' hari', 'class' => 'bg-danger'];
        }

        if ($diff === 0) {
            return ['label' => 'Jatuh tempo hari ini', 'class' => 'bg-danger'];
        }

        if ($diff <= 7) {
            return ['label' => 'Tinggal ' . $diff . ' hari', 'class' => 'bg-warning text-dark'];
        }

        return ['label' => $diff . ' hari lagi', 'class' => 'bg-success'];
    }
}

if (! function_exists('simpan_foto')) {
    /**
     * Simpan upload foto ke public/uploads/{folder}.
     *
     * Semua pemeriksaan (jenis file, ukuran, folder tujuan) dilakukan di
     * sini agar pesan error spesifik — bukan pesan generik — sehingga
     * pengguna langsung tahu apa yang salah.
     *
     * @param \CodeIgniter\HTTP\Files\UploadedFile|null $file
     *
     * @return array{nama: ?string, error: ?string}
     *         nama  : nama file tersimpan (null bila tidak ada foto baru)
     *         error : pesan error (null bila tidak ada masalah)
     */
    function simpan_foto($file, string $folder, int $id = 0): array
    {
        // Tidak ada file yang dikirim sama sekali (input dibiarkan kosong).
        if ($file === null) {
            return ['nama' => null, 'error' => null];
        }

        if (! $file instanceof \CodeIgniter\HTTP\Files\UploadedFile) {
            return ['nama' => null, 'error' => 'File foto tidak valid. Silakan pilih ulang gambar.'];
        }

        // Field foto dikirim tapi tanpa file (browser mengirim nama kosong).
        $err = (int) $file->getError();
        if ($err === UPLOAD_ERR_NO_FILE) {
            return ['nama' => null, 'error' => null];
        }

        if ($err !== UPLOAD_ERR_OK) {
            return ['nama' => null, 'error' => pesan_upload_error($err)];
        }

        if ($file->hasMoved()) {
            return ['nama' => null, 'error' => 'File foto sudah diproses sebelumnya. Muat ulang halaman lalu coba lagi.'];
        }

        // Ukuran maksimal 2 MB
        $maks = 2 * 1024 * 1024;
        $size = (int) $file->getSize();
        if ($size <= 0) {
            return ['nama' => null, 'error' => 'File foto kosong (0 byte). Pilih gambar lain.'];
        }
        if ($size > $maks) {
            $mb = round($size / 1048576, 1);
            return ['nama' => null, 'error' => 'Ukuran foto terlalu besar (' . $mb . ' MB). Maksimal 2 MB.'];
        }

        // Jenis file: diperiksa dari ISI file (finfo), bukan dari ekstensi.
        $mime  = (string) $file->getMimeType();
        $boleh = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'image/gif'  => 'gif',
            'image/bmp'  => 'bmp',
        ];

        if (! array_key_exists($mime, $boleh)) {
            $jenis = $mime !== '' ? $mime : 'tidak dikenal';

            return [
                'nama'  => null,
                'error' => 'File yang dipilih bukan gambar yang didukung (terdeteksi: ' . $jenis
                    . '). Format yang diperbolehkan: JPG, JPEG, PNG, WEBP, GIF, atau BMP.',
            ];
        }

        // Pastikan folder tujuan ada dan bisa ditulisi.
        $dir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . $folder;

        if (! is_dir($dir) && ! @mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return ['nama' => null, 'error' => 'Folder uploads/' . $folder . ' gagal dibuat. Periksa izin folder public/uploads.'];
        }

        if (! is_writable($dir)) {
            return ['nama' => null, 'error' => 'Folder uploads/' . $folder . ' tidak bisa ditulisi. Periksa izin folder public/uploads.'];
        }

        $nama = $folder . '_' . ($id > 0 ? $id . '_' : '') . time() . '_' . bin2hex(random_bytes(3)) . '.' . $boleh[$mime];

        try {
            $file->move($dir, $nama, true);
        } catch (\Throwable $e) {
            return ['nama' => null, 'error' => 'Foto gagal disimpan: ' . $e->getMessage()];
        }

        if (! is_file($dir . DIRECTORY_SEPARATOR . $nama)) {
            return ['nama' => null, 'error' => 'Foto gagal disimpan ke uploads/' . $folder . '. Periksa izin folder.'];
        }

        return ['nama' => $nama, 'error' => null];
    }
}

if (! function_exists('pesan_upload_error')) {
    /**
     * Pesan error spesifik berdasarkan kode error upload PHP.
     */
    function pesan_upload_error(int $err): string
    {
        return match ($err) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE =>
                'Ukuran foto melebihi batas yang diizinkan server (maksimal 2 MB).',
            UPLOAD_ERR_PARTIAL =>
                'Foto gagal diunggah karena transfer terputus. Coba lagi.',
            UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE =>
                'Server gagal menyimpan foto. Periksa izin folder sementara PHP.',
            UPLOAD_ERR_EXTENSION =>
                'Upload foto dihentikan oleh ekstensi server. Coba format lain.',
            default =>
                'Foto gagal diunggah (kode error ' . $err . '). Coba lagi atau pilih gambar lain.',
        };
    }
}

if (! function_exists('hapus_foto')) {
    /**
     * Hapus file foto lama.
     */
    function hapus_foto(?string $namaFile, string $folder): void
    {
        if ($namaFile === null || $namaFile === '') {
            return;
        }

        $path = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . $folder . DIRECTORY_SEPARATOR . basename($namaFile);

        if (is_file($path)) {
            @unlink($path);
        }
    }
}
