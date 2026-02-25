<?php
/**
 * FileUpload Class
 * Handle upload bukti pembayaran dengan error diagnostik lengkap
 */
class FileUpload {
    private string $uploadDir;
    private array  $allowedMime;
    private array  $allowedExt;
    private int    $maxSize;
    private array  $errors = [];

    public function __construct() {
        $this->uploadDir   = '/var/www/html/public/uploads/payment-proofs/';
        $this->allowedMime = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
        $this->allowedExt  = ['jpg', 'jpeg', 'png', 'pdf'];
        $this->maxSize     = (int)(getenv('UPLOAD_MAX_SIZE') ?: 5242880);
    }

    /**
     * Upload file bukti pembayaran
     */
    public function upload(array $file): string|false {
        $this->errors = [];

        // 1. Pastikan direktori ada & writable, buat jika perlu
        if (!$this->ensureUploadDir()) {
            return false;
        }

        // 2. Validasi
        if (!$this->validate($file)) {
            return false;
        }

        // 3. Generate nama file unik
        $ext      = $this->getExtension($file['name']);
        $filename = 'proof-' . uniqid('', true) . '-' . time() . '.' . $ext;
        $dest     = $this->uploadDir . $filename;

        // 4. Pindahkan file
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            // Diagnosis detail
            $dirWritable = is_writable($this->uploadDir) ? 'writable' : 'NOT writable';
            $tmpExists   = file_exists($file['tmp_name']) ? 'exists' : 'NOT exists';
            Logger::error("move_uploaded_file gagal: dest={$dest}, dir={$dirWritable}, tmp={$tmpExists}");
            $this->errors[] = "Gagal menyimpan file ke server. (Dir: {$dirWritable})";
            return false;
        }

        @chmod($dest, 0644);
        Logger::info("Upload berhasil: {$filename}");
        return $filename;
    }

    /**
     * Pastikan direktori upload ada dan writable
     */
    private function ensureUploadDir(): bool {
        if (!is_dir($this->uploadDir)) {
            if (!@mkdir($this->uploadDir, 0777, true)) {
                $this->errors[] = 'Direktori upload tidak dapat dibuat.';
                Logger::error("Gagal buat dir: {$this->uploadDir}");
                return false;
            }
        }

        if (!is_writable($this->uploadDir)) {
            // Coba fix permission
            @chmod($this->uploadDir, 0777);
            if (!is_writable($this->uploadDir)) {
                $this->errors[] = 'Direktori upload tidak memiliki izin tulis. Hubungi admin.';
                Logger::error("Dir tidak writable: {$this->uploadDir}");
                return false;
            }
        }

        return true;
    }

    /**
     * Validasi file
     */
    private function validate(array $file): bool {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $this->errors[] = $this->uploadErrorMsg($file['error']);
            return false;
        }

        if ($file['size'] === 0) {
            $this->errors[] = 'File kosong / ukuran 0 byte.';
            return false;
        }

        if ($file['size'] > $this->maxSize) {
            $mb = round($this->maxSize / 1024 / 1024, 1);
            $this->errors[] = "File terlalu besar. Maksimal {$mb}MB.";
            return false;
        }

        // Validasi MIME type via finfo
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            if (!in_array($mime, $this->allowedMime, true)) {
                $this->errors[] = "Tipe file '{$mime}' tidak diizinkan. Hanya JPG, PNG, PDF.";
                return false;
            }
        }

        // Validasi ekstensi
        $ext = strtolower($this->getExtension($file['name']));
        if (!in_array($ext, $this->allowedExt, true)) {
            $this->errors[] = "Ekstensi '.{$ext}' tidak valid. Gunakan JPG, PNG, atau PDF.";
            return false;
        }

        return true;
    }

    private function getExtension(string $filename): string {
        return strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    }

    public function delete(string $filename): bool {
        if (empty($filename)) return false;
        $path = $this->uploadDir . $filename;
        return file_exists($path) ? @unlink($path) : false;
    }

    public function getErrors(): array {
        return $this->errors;
    }

    private function uploadErrorMsg(int $code): string {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File melebihi batas ukuran upload.',
            UPLOAD_ERR_PARTIAL   => 'File tidak terupload sempurna, coba lagi.',
            UPLOAD_ERR_NO_FILE   => 'Tidak ada file yang dipilih.',
            UPLOAD_ERR_NO_TMP_DIR => 'Temporary folder tidak ditemukan.',
            UPLOAD_ERR_CANT_WRITE => 'Server tidak bisa menulis file.',
            default => "Error upload tidak diketahui (kode: {$code}).",
        };
    }
}
