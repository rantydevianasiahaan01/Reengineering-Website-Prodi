<?php

namespace App\Support;

use RuntimeException;

/**
 * PB-13 · Membaca file tabel (CSV atau Excel .xlsx) menjadi array baris asosiatif
 * [ ['nim' => ..., 'nama' => ...], ... ] berdasarkan baris judul (header) pertama.
 *
 * - CSV: pemisah koma atau titik koma terdeteksi otomatis, BOM UTF-8 dibuang.
 * - XLSX: dibaca langsung dari XML di dalam file (butuh ekstensi PHP "zip"), sheet pertama.
 * Judul kolom dinormalkan: huruf kecil, spasi -> garis bawah ("Dosen Wali" -> "dosen_wali").
 */
class BacaTabel
{
    public const MAKS_BARIS = 2000;

    public static function baca(string $path, string $ekstensi): array
    {
        $rows = strtolower($ekstensi) === 'xlsx' ? self::xlsx($path) : self::csv($path);
        $rows = array_values(array_filter($rows, fn ($r) => count(array_filter($r, fn ($v) => trim((string) $v) !== '')) > 0));
        if (count($rows) < 2) {
            throw new RuntimeException('File kosong atau hanya berisi judul kolom.');
        }
        if (count($rows) - 1 > self::MAKS_BARIS) {
            throw new RuntimeException('Maksimal ' . self::MAKS_BARIS . ' baris per impor. Bagi file menjadi beberapa bagian.');
        }
        $judul = array_map(fn ($h) => preg_replace('/[^a-z0-9_]/', '', str_replace([' ', '-'], '_', strtolower(trim((string) $h)))), $rows[0]);
        $hasil = [];
        foreach (array_slice($rows, 1) as $r) {
            $baris = [];
            foreach ($judul as $i => $h) {
                if ($h !== '') {
                    $v = isset($r[$i]) ? trim((string) $r[$i]) : '';
                    $baris[$h] = $v === '' ? null : $v;
                }
            }
            $hasil[] = $baris;
        }
        return $hasil;
    }

    private static function csv(string $path): array
    {
        $isi = file_get_contents($path);
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi);              // buang BOM
        if (!mb_check_encoding($isi, 'UTF-8')) {
            $isi = mb_convert_encoding($isi, 'UTF-8', 'Windows-1252'); // CSV dari Excel Windows
        }
        $barisPertama = strtok($isi, "\n");
        $pemisah = substr_count($barisPertama, ';') > substr_count($barisPertama, ',') ? ';' : ',';
        $f = fopen('php://temp', 'r+');
        fwrite($f, $isi);
        rewind($f);
        $rows = [];
        while (($r = fgetcsv($f, 0, $pemisah, '"', '')) !== false) {
            $rows[] = $r;
        }
        fclose($f);
        return $rows;
    }

    private static function xlsx(string $path): array
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new RuntimeException('Server belum mengaktifkan ekstensi PHP "zip" untuk membaca Excel. Simpan file sebagai CSV, atau aktifkan extension=zip di php.ini.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File Excel tidak dapat dibuka. Pastikan formatnya .xlsx.');
        }
        $strings = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $sx = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET);
            foreach ($sx->si as $si) {
                $strings[] = isset($si->t) ? (string) $si->t : implode('', array_map('strval', iterator_to_array($si->xpath('.//*[local-name()="t"]'), false)));
            }
        }
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheet === false) {
            throw new RuntimeException('Sheet pertama tidak ditemukan di file Excel.');
        }
        $sx = simplexml_load_string($sheet, \SimpleXMLElement::class, LIBXML_NONET);
        $rows = [];
        foreach ($sx->sheetData->row as $row) {
            $r = [];
            foreach ($row->c as $c) {
                $kolom = self::indeksKolom(preg_replace('/[0-9]/', '', (string) $c['r']));
                $tipe = (string) $c['t'];
                $nilai = match ($tipe) {
                    's' => $strings[(int) $c->v] ?? '',
                    'inlineStr' => (string) ($c->is->t ?? ''),
                    'b' => ((string) $c->v) === '1' ? 'TRUE' : 'FALSE',
                    default => (string) $c->v,
                };
                $r[$kolom] = $nilai;
            }
            if ($r) {
                $maks = max(array_keys($r));
                $rows[] = array_map(fn ($i) => $r[$i] ?? '', range(0, $maks));
            }
        }
        return $rows;
    }

    private static function indeksKolom(string $huruf): int
    {
        $n = 0;
        foreach (str_split(strtoupper($huruf)) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }
        return $n - 1;
    }
}
