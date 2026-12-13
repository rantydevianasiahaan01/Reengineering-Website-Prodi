<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Generator PDF e-sertifikat ringan (tanpa dependensi eksternal) untuk peserta kegiatan yang hadir.
 */
class SertifikatPdf
{
    private static function esc(string $teks): string
    {
        $ascii = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $teks) ?: $teks;
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $ascii);
    }

    /** Menghasilkan biner PDF A4 landscape berisi nama peserta, judul kegiatan, tanggal, dan nomor sertifikat. */
    public static function buat(string $nama, string $nomorSertifikat, string $judulKegiatan, ?string $tanggalMulai = null): string
    {
        $tgl = $tanggalMulai ? Carbon::parse($tanggalMulai)->locale('id')->translatedFormat('d F Y') : '-';
        $judulPotong = Str::limit($judulKegiatan, 85);

        $barisTeks = fn (string $font, int $size, float $x, float $y, string $text, string $rgb = '0.06 0.11 0.30') =>
            sprintf("BT /%s %d Tf %s rg %.2f %.2f Td (%s) Tj ET\n", $font, $size, $rgb, $x, $y, self::esc($text));

        $stream = "0.06 0.11 0.30 RG 3 w 28 28 786 539 re S\n"
            . "0.80 0.58 0.12 RG 1.2 w 38 38 766 519 re S\n"
            . $barisTeks('F2', 13, 72, 495, 'PROGRAM STUDI S1 INFORMATIKA - INSTITUT TEKNOLOGI DEL', '0.13 0.52 0.76')
            . $barisTeks('F2', 32, 72, 442, 'E-SERTIFIKAT')
            . $barisTeks('F1', 12, 72, 412, 'Nomor: ' . $nomorSertifikat, '0.35 0.40 0.48')
            . $barisTeks('F1', 14, 72, 355, 'Diberikan kepada:')
            . $barisTeks('F2', 26, 72, 315, $nama)
            . $barisTeks('F1', 14, 72, 265, 'Atas partisipasinya sebagai Peserta dalam kegiatan:')
            . $barisTeks('F2', 17, 72, 232, $judulPotong)
            . $barisTeks('F1', 12, 72, 195, 'Tanggal Pelaksanaan: ' . $tgl, '0.35 0.40 0.48')
            . $barisTeks('F1', 11, 72, 95, 'Dokumen ini diterbitkan secara elektronik oleh Sistem Informasi Prodi S1 Informatika IT Del.', '0.45 0.50 0.58');

        $objek = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>",
            4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>",
            6 => "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objek as $id => $isi) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$isi}\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objek) + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= count($objek); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size " . (count($objek) + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF\n";

        return $pdf;
    }

    /** Simpan file PDF e-sertifikat ke disk 'local' dan catat di tabel berkas; mengembalikan berkas.id. */
    public static function simpanUntukPeserta(object $peserta, object $kegiatan, int $userId): int
    {
        $pdf = self::buat($peserta->nama, $peserta->nomor_sertifikat, $kegiatan->judul, $kegiatan->mulai ?? null);
        $nama = Str::uuid() . '.pdf';
        $path = "sertifikat/{$nama}";
        Storage::disk('local')->put($path, $pdf);

        return DB::table('berkas')->insertGetId([
            'nama_asli' => 'e-sertifikat-' . Str::slug($peserta->kode_pendaftaran) . '.pdf',
            'nama_tersimpan' => $nama,
            'path_penyimpanan' => $path,
            'jenis' => 'dokumen',
            'mime_type' => 'application/pdf',
            'ekstensi' => 'pdf',
            'ukuran_byte' => strlen($pdf),
            'checksum_sha256' => hash('sha256', $pdf),
            'diunggah_oleh' => $userId,
        ]);
    }
}
