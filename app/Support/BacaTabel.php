<?php

namespace App\Support;

use RuntimeException;

/**
 * PB-13 · Membaca file tabel (CSV atau Excel .xlsx) menjadi array baris asosiatif
 * [ ['nim' => ..., 'nama' => ...], ... ] berdasarkan baris judul (header) pertama.
 *
 * - CSV: pemisah koma atau titik koma terdeteksi otomatis, BOM UTF-8 dibuang.
 * - XLSX: dibaca langsung dari XML di dalam file (butuh ekstensi PHP "zip"), SEMUA sheet (bacaSemua).
 * Judul kolom dinormalkan: huruf kecil, spasi -> garis bawah ("Dosen Wali" -> "dosen_wali").
 */
class BacaTabel
{
    public const MAKS_BARIS = 2000;

    /** Satu tabel (CSV, atau sheet pertama Excel). */
    public static function baca(string $path, string $ekstensi): array
    {
        $semua = self::bacaSemua($path, $ekstensi);
        return reset($semua) ?: [];
    }

    /**
     * Semua sheet: ['Lulusan' => [baris...], 'Aktif' => [...]]. CSV dianggap satu sheet bernama "csv".
     * Sheet tanpa isi dilewati. Total baris semua sheet dibatasi MAKS_BARIS.
     */
    public static function bacaSemua(string $path, string $ekstensi, bool $ambilTautan = false): array
    {
        $mentah = strtolower($ekstensi) === 'xlsx' ? self::xlsx($path, $ambilTautan) : ['csv' => self::csv($path)];
        $hasil = [];
        $total = 0;
        foreach ($mentah as $nama => $rows) {
            $rows = array_values(array_filter($rows, fn ($r) => count(array_filter($r, fn ($v) => trim((string) $v) !== '')) > 0));
            if (count($rows) < 2) {
                continue;
            }
            $judul = array_map(fn ($h) => preg_replace('/[^a-z0-9_]/', '', str_replace([' ', '-'], '_', strtolower(trim((string) $h)))), $rows[0]);
            $tabel = [];
            foreach (array_slice($rows, 1) as $r) {
                $baris = [];
                foreach ($judul as $i => $h) {
                    if ($h !== '') {
                        $v = isset($r[$i]) ? trim((string) $r[$i]) : '';
                        $baris[$h] = $v === '' ? null : $v;
                    }
                }
                if (array_filter($baris, fn ($v) => $v !== null)) {   // abaikan baris yang hanya berisi tabel ringkasan di kolom lain
                    $tabel[] = $baris;
                }
            }
            if ($tabel) {
                $hasil[$nama] = $tabel;
                $total += count($tabel);
            }
        }
        if (!$hasil) {
            throw new RuntimeException('File kosong atau hanya berisi judul kolom.');
        }
        if ($total > self::MAKS_BARIS) {
            throw new RuntimeException('Maksimal ' . self::MAKS_BARIS . ' baris per impor. Bagi file menjadi beberapa bagian.');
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

    /** @param bool $ambilTautan sel ber-hyperlink diganti URL-nya (mis. "Lihat bukti" -> https://...) */
    private static function xlsx(string $path, bool $ambilTautan = false): array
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
        // daftar sheet sesuai urutan di Excel (workbook.xml + relasinya)
        $daftar = [];
        $wb = $zip->getFromName('xl/workbook.xml');
        $rel = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wb !== false && $rel !== false) {
            $target = [];
            foreach (simplexml_load_string($rel, \SimpleXMLElement::class, LIBXML_NONET)->Relationship as $r) {
                $target[(string) $r['Id']] = ltrim(preg_replace('#^/?xl/#', '', (string) $r['Target']), '/');
            }
            $wx = simplexml_load_string($wb, \SimpleXMLElement::class, LIBXML_NONET);
            foreach ($wx->sheets->sheet as $sh) {
                $rid = (string) $sh->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                if (isset($target[$rid])) {
                    $daftar[(string) $sh['name']] = 'xl/' . $target[$rid];
                }
            }
        }
        if (!$daftar) {
            $daftar = ['Sheet1' => 'xl/worksheets/sheet1.xml'];
        }
        $hasil = [];
        foreach ($daftar as $nama => $file) {
            $sheet = $zip->getFromName($file);
            if ($sheet !== false) {
                $hasil[$nama] = self::barisSheet($sheet, $strings, $ambilTautan ? self::tautanSheet($zip, $file, $sheet) : []);
            }
        }
        $zip->close();
        if (!$hasil) {
            throw new RuntimeException('Sheet tidak ditemukan di file Excel.');
        }
        return $hasil;
    }

    /** @return array<string, string> referensi sel ("L5") -> URL hyperlink eksternal (http/https) */
    private static function tautanSheet(\ZipArchive $zip, string $file, string $sheet): array
    {
        $sx = simplexml_load_string($sheet, \SimpleXMLElement::class, LIBXML_NONET);
        if (!isset($sx->hyperlinks)) {
            return [];
        }
        $relXml = $zip->getFromName(dirname($file) . '/_rels/' . basename($file) . '.rels');
        $target = [];
        if ($relXml !== false) {
            foreach (simplexml_load_string($relXml, \SimpleXMLElement::class, LIBXML_NONET)->Relationship as $r) {
                $target[(string) $r['Id']] = (string) $r['Target'];
            }
        }
        $hasil = [];
        foreach ($sx->hyperlinks->hyperlink as $h) {
            $rid = (string) $h->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            $url = trim($target[$rid] ?? '');
            if ($url === '' || !preg_match('#^https?://#i', $url)) {
                continue;
            }
            // ref bisa satu sel ("L5") atau rentang dalam satu kolom ("L5:L7")
            [$awal, $akhir] = array_pad(explode(':', strtoupper((string) $h['ref'])), 2, null);
            $kol = preg_replace('/\d/', '', $awal);
            $dari = (int) preg_replace('/\D/', '', $awal);
            $sampai = $akhir ? (int) preg_replace('/\D/', '', $akhir) : $dari;
            for ($b = $dari; $b <= min($sampai, $dari + self::MAKS_BARIS); $b++) {
                $hasil[$kol . $b] = $url;
            }
        }

        return $hasil;
    }

    private static function barisSheet(string $sheet, array $strings, array $tautan = []): array
    {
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
                // angka bulat yang disimpan Excel sebagai 2014.0 / 2014 -> "2014"
                if ($tipe === '' && preg_match('/^-?\d+\.0+$/', $nilai)) {
                    $nilai = preg_replace('/\.0+$/', '', $nilai);
                }
                $ref = strtoupper((string) $c['r']);
                if (isset($tautan[$ref]) && !preg_match('#^https?://#i', $nilai)) {
                    $nilai = $tautan[$ref];
                }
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
