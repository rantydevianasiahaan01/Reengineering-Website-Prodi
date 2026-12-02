<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\ContohDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** PB-13 · Impor data mahasiswa dari CSV / Excel */
class PB13ImporMahasiswaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ContohDataSeeder::class);
        $this->admin = User::forceCreate(['nama' => 'Admin', 'email' => 'a@t.test', 'password_hash' => 'Rahasia#123',
            'role_id' => Role::where('kode', 'admin')->value('id'), 'aktif' => true]);
    }

    private function unggah(string $isi, string $nama = 'data.csv')
    {
        return $this->actingAs($this->admin)->post('/admin/mahasiswa/impor',
            ['berkas' => UploadedFile::fake()->createWithContent($nama, $isi)]);
    }

    public function test_templat_bisa_diunduh(): void
    {
        $r = $this->actingAs($this->admin)->get('/admin/mahasiswa/templat-impor')->assertOk();
        $this->assertStringContainsString('nim;nama;email;angkatan', $r->getContent());
    }

    public function test_impor_csv_valid_gagal_dan_dilewati(): void
    {
        DB::table('mahasiswa')->insert(['nim' => 'IF55001', 'nama' => 'Lama', 'email' => 'lama@t.test', 'angkatan' => 2023]);
        $csv = "nim;nama;email;angkatan;nidn_dosen_wali\n"
             . "IF55001;Lama;lama@t.test;2023;\n"          // dilewati: NIM sudah ada
             . "IF55002;Baru Satu;b1@t.test;2024;0011028801\n"
             . "IF55003;Baru Dua;b2@t.test;2024;\n"
             . "IF55004;Angkatan Salah;x@t.test;abc;\n"    // gagal: angkatan bukan angka
             . "IF55005;Wali Salah;w@t.test;2024;999\n";   // gagal: NIDN tidak ada
        $this->unggah($csv)->assertSessionHas('ok', fn ($p) => str_contains($p, '2 mahasiswa tersimpan, 1 dilewati, 2 gagal'))
            ->assertSessionHas('impor_hasil', fn ($h) => $h['gagal'][0]['baris'] === 5 && str_contains($h['gagal'][1]['alasan'], 'NIDN'));

        $this->assertDatabaseHas('mahasiswa', ['nim' => 'IF55002', 'sumber_data' => 'impor']);
        $this->assertDatabaseMissing('mahasiswa', ['nim' => 'IF55004']);
        $this->assertSame(1, DB::table('mahasiswa')->where('nim', 'IF55001')->count());
        $this->assertDatabaseHas('impor_mahasiswa_log', ['berhasil' => 2, 'dilewati' => 1, 'gagal' => 2, 'sumber' => 'csv']);
        $this->assertSame(3, DB::table('impor_mahasiswa_gagal')->count());
    }

    /** File seperti data SIAKAD: 2 sheet (Lulusan, Aktif), tanpa email & tanpa kolom status. */
    public function test_excel_dua_sheet_tanpa_email(): void
    {
        if (! class_exists(\ZipArchive::class)) {
            $this->markTestSkipped('Ekstensi zip tidak aktif.');
        }
        $sheet = fn (array $baris) => '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            . implode('', array_map(fn ($r, $i) => '<row r="' . ($i + 1) . '">' . implode('', array_map(fn ($v, $k) =>
                '<c r="' . chr(65 + $k) . ($i + 1) . '"' . (is_int($v) ? '><v>' . $v . '</v>' : ' t="inlineStr"><is><t>' . $v . '</t></is>') . '</c>', $r, array_keys($r))) . '</row>', $baris, array_keys($baris)))
            . '</sheetData></worksheet>';
        $path = tempnam(sys_get_temp_dir(), 'x') . '.xlsx';
        $z = new \ZipArchive();
        $z->open($path, \ZipArchive::CREATE);
        $z->addFromString('xl/workbook.xml', '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Lulusan" sheetId="1" r:id="rId1"/><sheet name="Aktif" sheetId="2" r:id="rId2"/></sheets></workbook>');
        $z->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Target="worksheets/sheet2.xml"/></Relationships>');
        $z->addFromString('xl/worksheets/sheet1.xml', $sheet([['NIM', 'Nama ', 'Prodi', 'Angkatan'], ['11S14001', 'Lulusan Lama', 'S1 Informatika', 2014]]));
        $z->addFromString('xl/worksheets/sheet2.xml', $sheet([['NIM', 'Nama ', 'Prodi', 'Angkatan'], ['11S26001', 'Mahasiswa Baru', 'S1 Informatika', 2026]]));
        $z->close();

        $this->actingAs($this->admin)->post('/admin/mahasiswa/impor', ['berkas' => new UploadedFile($path, 'siakad.xlsx', null, null, true)])
            ->assertSessionHas('ok', fn ($p) => str_contains($p, '2 mahasiswa tersimpan (termasuk 1 lulusan'));
        $this->assertDatabaseHas('mahasiswa', ['nim' => '11S14001', 'status' => 'lulus', 'email' => null]);
        $this->assertDatabaseHas('mahasiswa', ['nim' => '11S26001', 'status' => 'aktif']);
        $this->assertDatabaseHas('alumni', ['nim' => '11S14001', 'tahun_lulus' => 2018]);    // angkatan + 4
        $this->assertDatabaseMissing('alumni', ['nim' => '11S26001']);
    }

    public function test_kolom_wajib_tidak_ada_ditolak(): void
    {
        $this->unggah("nama,email\nA,a@t.test\n")->assertSessionHasErrors('berkas');
        $this->assertSame(0, DB::table('impor_mahasiswa_log')->count());
    }

    public function test_format_selain_csv_xlsx_ditolak(): void
    {
        $this->unggah('isi', 'data.pdf')->assertSessionHasErrors('berkas');
    }

    public function test_impor_xlsx(): void
    {
        if (! class_exists(\ZipArchive::class)) {
            $this->markTestSkipped('Ekstensi zip tidak aktif.');
        }
        $path = tempnam(sys_get_temp_dir(), 'x') . '.xlsx';
        $z = new \ZipArchive();
        $z->open($path, \ZipArchive::CREATE);
        $z->addFromString('xl/sharedStrings.xml', '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>nim</t></si><si><t>nama</t></si><si><t>email</t></si><si><t>angkatan</t></si><si><t>IF66001</t></si><si><t>Dari Excel</t></si><si><t>x@t.test</t></si></sst>');
        $z->addFromString('xl/worksheets/sheet1.xml', '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            . '<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c><c r="D1" t="s"><v>3</v></c></row>'
            . '<row r="2"><c r="A2" t="s"><v>4</v></c><c r="B2" t="s"><v>5</v></c><c r="C2" t="s"><v>6</v></c><c r="D2"><v>2025</v></c></row>'
            . '</sheetData></worksheet>');
        $z->close();
        $this->actingAs($this->admin)->post('/admin/mahasiswa/impor', ['berkas' => new UploadedFile($path, 'data.xlsx', null, null, true)])
            ->assertSessionHas('ok');
        $this->assertDatabaseHas('mahasiswa', ['nim' => 'IF66001', 'nama' => 'Dari Excel', 'angkatan' => 2025]);
        $this->assertDatabaseHas('impor_mahasiswa_log', ['sumber' => 'excel']);
    }
}
