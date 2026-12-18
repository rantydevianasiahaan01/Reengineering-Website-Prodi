# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: m03-dosen-admin.spec.mjs >> M03 Dosen (Admin) >> TC-M03-10 Sinkronisasi SINTA dari form edit dosen berhasil menyimpan metrik
- Location: tests-e2e\m03-dosen-admin.spec.mjs:73:5

# Error details

```
Test timeout of 60000ms exceeded.
```

```
Error: locator.click: Test timeout of 60000ms exceeded.
Call log:
  - waiting for locator('.panel-flush table.data tbody tr').filter({ hasText: 'Dosen Uji 01' }).first().getByRole('link', { name: 'Edit', exact: true })

```

# Page snapshot

```yaml
- generic [ref=f1e2]:
  - link "Lewati ke konten" [ref=f1e3] [cursor=pointer]:
    - /url: "#konten"
  - generic [ref=f1e4]:
    - complementary "Navigasi admin" [ref=f1e5]:
      - link "Admin Prodi S1 Informatika" [ref=f1e6] [cursor=pointer]:
        - /url: /admin
        - generic [aria-hidden] [ref=f1e7]: </>
        - generic [ref=f1e8]:
          - strong [ref=f1e9]: Admin Prodi
          - generic [ref=f1e10]: S1 Informatika
      - navigation "Menu admin" [ref=f1e11]:
        - generic [ref=f1e12]: Utama
        - link "Dashboard" [ref=f1e13] [cursor=pointer]:
          - /url: /admin
        - generic [ref=f1e14]: Konten prodi
        - link "Profil & Visi Misi" [ref=f1e15] [cursor=pointer]:
          - /url: /admin/profil
        - link "Data Dosen" [ref=f1e16] [cursor=pointer]:
          - /url: ""
        - link "Data Mahasiswa" [ref=f1e17] [cursor=pointer]:
          - /url: /admin/mahasiswa
        - link "Riset & Publikasi" [ref=f1e18] [cursor=pointer]:
          - /url: /admin/riset
        - link "Kegiatan" [ref=f1e19] [cursor=pointer]:
          - /url: /admin/kegiatan
        - link "Alumni & Tracer" [ref=f1e20] [cursor=pointer]:
          - /url: /admin/alumni
        - link "Berita, Pengumuman & Mitra" [ref=f1e21] [cursor=pointer]:
          - /url: /admin/berita
        - link "Kurikulum & RPS" [ref=f1e22] [cursor=pointer]:
          - /url: /admin/kurikulum
        - link "Kalender Akademik" [ref=f1e23] [cursor=pointer]:
          - /url: /admin/kalender
        - link "Dokumen Mutu" [ref=f1e24] [cursor=pointer]:
          - /url: /admin/dokumen-mutu
        - link "Pesan Masuk" [ref=f1e25] [cursor=pointer]:
          - /url: /admin/pesan
        - link "Layanan Masuk" [ref=f1e26] [cursor=pointer]:
          - /url: /admin/layanan
        - link "SINTA & Scopus" [ref=f1e27] [cursor=pointer]:
          - /url: /admin/sinkronisasi
        - link "Unggah Banyak File" [ref=f1e28] [cursor=pointer]:
          - /url: /admin/unggah
      - generic [ref=f1e29]:
        - generic [ref=f1e30]: "Bahasa:"
        - button "ID" [pressed] [ref=f1e31] [cursor=pointer]
        - generic [aria-hidden] [ref=f1e32]: "|"
        - button "EN" [ref=f1e33] [cursor=pointer]
      - button "Aktifkan mode gelap" [ref=f1e34] [cursor=pointer]: Mode Gelap
      - link "Lihat situs publik ↗" [ref=f1e37] [cursor=pointer]:
        - /url: /
      - button "Keluar (Admin Prodi Uji)" [ref=f1e38] [cursor=pointer]
    - main [ref=f1e39]:
      - generic [ref=f1e40]:
        - generic [ref=f1e42]:
          - heading "Data Dosen" [level=1] [ref=f1e43]
          - text: 24 dosen tetap · 0 dosen tidak tetap · 0 tugas belajar
        - generic [ref=f1e44]:
          - button "Impor Excel / PDDikti" [ref=f1e45] [cursor=pointer]
          - button "Sinkronkan CIS" [ref=f1e46] [cursor=pointer]
          - link "+ Tambah Dosen" [ref=f1e47] [cursor=pointer]:
            - /url: "?tambah=1"
      - generic [ref=f1e48]:
        - generic [ref=f1e49]:
          - generic [ref=f1e50]: Dosen tetap
          - generic [ref=f1e51]: "24"
        - generic [ref=f1e52]:
          - generic [ref=f1e53]: Tidak tetap
          - generic [ref=f1e54]: "0"
        - generic [ref=f1e55]:
          - generic [ref=f1e56]: Tugas belajar
          - generic [ref=f1e57]: "0"
        - generic [ref=f1e58]:
          - generic [ref=f1e59]: Bergelar S3
          - generic [ref=f1e60]: "5"
        - generic [ref=f1e61]:
          - generic [ref=f1e62]: Data belum lengkap
          - generic [ref=f1e63]: "23"
      - generic [ref=f1e64]:
        - generic [ref=f1e65]:
          - generic [ref=f1e66]:
            - generic [ref=f1e67]: Cari
            - searchbox "Cari" [ref=f1e68]
          - combobox "Filter jabatan fungsional" [ref=f1e69]:
            - option "Semua jafung" [selected]
            - option "Tenaga Pengajar"
            - option "Asisten Ahli"
            - option "Lektor"
            - option "Lektor Kepala"
            - option "Profesor"
          - combobox "Filter status" [ref=f1e70]:
            - option "Semua status" [selected]
            - option "Aktif"
            - option "Tidak aktif"
        - table [ref=f1e72]:
          - rowgroup [ref=f1e73]:
            - row [ref=f1e74]:
              - columnheader "Nama" [ref=f1e75]
              - columnheader "NIDN" [ref=f1e76]
              - columnheader "Jafung" [ref=f1e77]
              - columnheader "Pendidikan" [ref=f1e78]
              - columnheader "Kelompok keahlian" [ref=f1e79]
              - columnheader "Serdos" [ref=f1e80]
              - columnheader "Status" [ref=f1e81]
              - columnheader "Kelengkapan" [ref=f1e82]
              - columnheader "Aksi" [ref=f1e83]
          - rowgroup [ref=f1e85]:
            - row [ref=f1e86]:
              - cell "AR Anthon Roberto Tampubolon, S.Kom., M.T." [ref=f1e87]:
                - generic [ref=f1e88]:
                  - generic [ref=f1e89]: AR
                  - strong [ref=f1e90]: Anthon Roberto Tampubolon, S.Kom., M.T.
              - cell "0119098101" [ref=f1e91]
              - cell "Asisten Ahli" [ref=f1e92]
              - cell "S2" [ref=f1e93]
              - cell "Kecerdasan Buatan & Data Science" [ref=f1e94]
              - cell "Belum" [ref=f1e95]
              - cell "Aktif" [ref=f1e96]
              - cell "50%" [ref=f1e98]
              - cell [ref=f1e99]:
                - generic [ref=f1e100]:
                  - link "Edit" [ref=f1e101] [cursor=pointer]:
                    - /url: "?edit=10#form"
                  - text: ·
                  - link "Lihat (membuka tab baru)" [ref=f1e102] [cursor=pointer]:
                    - /url: /dosen/10
                    - text: Lihat
                    - generic [ref=f1e103]: (membuka tab baru)
                  - text: ·
                  - button "Hapus" [ref=f1e104] [cursor=pointer]
            - row [ref=f1e105]:
              - cell "AS Arie Satia Dharma, S.T., M.Kom." [ref=f1e106]:
                - generic [ref=f1e107]:
                  - generic [ref=f1e108]: AS
                  - strong [ref=f1e109]: Arie Satia Dharma, S.T., M.Kom.
              - cell "0927028002" [ref=f1e110]
              - cell "Lektor" [ref=f1e111]
              - cell "S2" [ref=f1e112]
              - cell "Kecerdasan Buatan & Data Science" [ref=f1e113]
              - cell "Belum" [ref=f1e114]
              - cell "Aktif" [ref=f1e115]
              - cell "100%" [ref=f1e117]
              - cell [ref=f1e118]:
                - generic [ref=f1e119]:
                  - link "Edit" [ref=f1e120] [cursor=pointer]:
                    - /url: "?edit=9#form"
                  - text: ·
                  - link "Lihat (membuka tab baru)" [ref=f1e121] [cursor=pointer]:
                    - /url: /dosen/9
                    - text: Lihat
                    - generic [ref=f1e122]: (membuka tab baru)
                  - text: ·
                  - button "Hapus" [ref=f1e123] [cursor=pointer]
            - row [ref=f1e124]:
              - cell "AC Dr. Arlinta Christy Barus, ST., M.InfoTech." [ref=f1e125]:
                - generic [ref=f1e126]:
                  - generic [ref=f1e127]: AC
                  - strong [ref=f1e128]: Dr. Arlinta Christy Barus, ST., M.InfoTech.
              - cell "0117027901" [ref=f1e129]
              - cell "Lektor Kepala" [ref=f1e130]
              - cell "S3" [ref=f1e131]
              - cell "Rekayasa Perangkat Lunak" [ref=f1e132]
              - cell "Belum" [ref=f1e133]
              - cell "Aktif" [ref=f1e134]
              - cell "33%" [ref=f1e136]
              - cell [ref=f1e137]:
                - generic [ref=f1e138]:
                  - link "Edit" [ref=f1e139] [cursor=pointer]:
                    - /url: "?edit=8#form"
                  - text: ·
                  - link "Lihat (membuka tab baru)" [ref=f1e140] [cursor=pointer]:
                    - /url: /dosen/8
                    - text: Lihat
                    - generic [ref=f1e141]: (membuka tab baru)
                  - text: ·
                  - button "Hapus" [ref=f1e142] [cursor=pointer]
            - row [ref=f1e143]:
              - cell "BS Dr. Budi Santoso, M.Kom." [ref=f1e144]:
                - generic [ref=f1e145]:
                  - generic [ref=f1e146]: BS
                  - strong [ref=f1e147]: Dr. Budi Santoso, M.Kom.
              - cell "0011028801" [ref=f1e148]
              - cell "Lektor" [ref=f1e149]
              - cell "S3" [ref=f1e150]
              - cell "Rekayasa Perangkat Lunak" [ref=f1e151]
              - cell "Belum" [ref=f1e152]
              - cell "Aktif" [ref=f1e153]
              - cell "83%" [ref=f1e155]
              - cell [ref=f1e156]:
                - generic [ref=f1e157]:
                  - link "Edit" [ref=f1e158] [cursor=pointer]:
                    - /url: "?edit=1#form"
                  - text: ·
                  - link "Lihat (membuka tab baru)" [ref=f1e159] [cursor=pointer]:
                    - /url: /dosen/1
                    - text: Lihat
                    - generic [ref=f1e160]: (membuka tab baru)
                  - text: ·
                  - button "Hapus" [ref=f1e161] [cursor=pointer]
            - row [ref=f1e162]:
              - cell "DB Dosen Batch 1" [ref=f1e163]:
                - generic [ref=f1e164]:
                  - generic [ref=f1e165]: DB
                  - strong [ref=f1e166]: Dosen Batch 1
              - cell "0177000001" [ref=f1e167]
              - cell "Lektor" [ref=f1e168]
              - cell "–" [ref=f1e169]
              - cell "–" [ref=f1e170]
              - cell "Belum" [ref=f1e171]
              - cell "Aktif" [ref=f1e172]
              - cell "17%" [ref=f1e174]
              - cell [ref=f1e175]:
                - generic [ref=f1e176]:
                  - link "Edit" [ref=f1e177] [cursor=pointer]:
                    - /url: "?edit=21#form"
                  - text: ·
                  - link "Lihat (membuka tab baru)" [ref=f1e178] [cursor=pointer]:
                    - /url: /dosen/21
                    - text: Lihat
                    - generic [ref=f1e179]: (membuka tab baru)
                  - text: ·
                  - button "Hapus" [ref=f1e180] [cursor=pointer]
            - row [ref=f1e181]:
              - cell "DB Dosen Batch 2" [ref=f1e182]:
                - generic [ref=f1e183]:
                  - generic [ref=f1e184]: DB
                  - strong [ref=f1e185]: Dosen Batch 2
              - cell "0177000002" [ref=f1e186]
              - cell "Lektor" [ref=f1e187]
              - cell "–" [ref=f1e188]
              - cell "–" [ref=f1e189]
              - cell "Belum" [ref=f1e190]
              - cell "Aktif" [ref=f1e191]
              - cell "17%" [ref=f1e193]
              - cell [ref=f1e194]:
                - generic [ref=f1e195]:
                  - link "Edit" [ref=f1e196] [cursor=pointer]:
                    - /url: "?edit=22#form"
                  - text: ·
                  - link "Lihat (membuka tab baru)" [ref=f1e197] [cursor=pointer]:
                    - /url: /dosen/22
                    - text: Lihat
                    - generic [ref=f1e198]: (membuka tab baru)
                  - text: ·
                  - button "Hapus" [ref=f1e199] [cursor=pointer]
            - row [ref=f1e200]:
              - cell "DB Dosen Batch 3" [ref=f1e201]:
                - generic [ref=f1e202]:
                  - generic [ref=f1e203]: DB
                  - strong [ref=f1e204]: Dosen Batch 3
              - cell "0177000003" [ref=f1e205]
              - cell "Lektor" [ref=f1e206]
              - cell "–" [ref=f1e207]
              - cell "–" [ref=f1e208]
              - cell "Belum" [ref=f1e209]
              - cell "Aktif" [ref=f1e210]
              - cell "17%" [ref=f1e212]
              - cell [ref=f1e213]:
                - generic [ref=f1e214]:
                  - link "Edit" [ref=f1e215] [cursor=pointer]:
                    - /url: "?edit=23#form"
                  - text: ·
                  - link "Lihat (membuka tab baru)" [ref=f1e216] [cursor=pointer]:
                    - /url: /dosen/23
                    - text: Lihat
                    - generic [ref=f1e217]: (membuka tab baru)
                  - text: ·
                  - button "Hapus" [ref=f1e218] [cursor=pointer]
            - row [ref=f1e219]:
              - cell "DB Dosen Batch 4" [ref=f1e220]:
                - generic [ref=f1e221]:
                  - generic [ref=f1e222]: DB
                  - strong [ref=f1e223]: Dosen Batch 4
              - cell "0177000004" [ref=f1e224]
              - cell "Lektor" [ref=f1e225]
              - cell "–" [ref=f1e226]
              - cell "–" [ref=f1e227]
              - cell "Belum" [ref=f1e228]
              - cell "Aktif" [ref=f1e229]
              - cell "17%" [ref=f1e231]
              - cell [ref=f1e232]:
                - generic [ref=f1e233]:
                  - link "Edit" [ref=f1e234] [cursor=pointer]:
                    - /url: "?edit=24#form"
                  - text: ·
                  - link "Lihat (membuka tab baru)" [ref=f1e235] [cursor=pointer]:
                    - /url: /dosen/24
                    - text: Lihat
                    - generic [ref=f1e236]: (membuka tab baru)
                  - text: ·
                  - button "Hapus" [ref=f1e237] [cursor=pointer]
            - row [ref=f1e238]:
              - cell "DB Dosen Batch 5" [ref=f1e239]:
                - generic [ref=f1e240]:
                  - generic [ref=f1e241]: DB
                  - strong [ref=f1e242]: Dosen Batch 5
              - cell "0177000005" [ref=f1e243]
              - cell "Lektor" [ref=f1e244]
              - cell "–" [ref=f1e245]
              - cell "–" [ref=f1e246]
              - cell "Belum" [ref=f1e247]
              - cell "Aktif" [ref=f1e248]
              - cell "17%" [ref=f1e250]
              - cell [ref=f1e251]:
                - generic [ref=f1e252]:
                  - link "Edit" [ref=f1e253] [cursor=pointer]:
                    - /url: "?edit=25#form"
                  - text: ·
                  - link "Lihat (membuka tab baru)" [ref=f1e254] [cursor=pointer]:
                    - /url: /dosen/25
                    - text: Lihat
                    - generic [ref=f1e255]: (membuka tab baru)
                  - text: ·
                  - button "Hapus" [ref=f1e256] [cursor=pointer]
            - row [ref=f1e257]:
              - cell "DB Dosen Batch 6" [ref=f1e258]:
                - generic [ref=f1e259]:
                  - generic [ref=f1e260]: DB
                  - strong [ref=f1e261]: Dosen Batch 6
              - cell "0177000006" [ref=f1e262]
              - cell "Lektor" [ref=f1e263]
              - cell "–" [ref=f1e264]
              - cell "–" [ref=f1e265]
              - cell "Belum" [ref=f1e266]
              - cell "Aktif" [ref=f1e267]
              - cell "17%" [ref=f1e269]
              - cell [ref=f1e270]:
                - generic [ref=f1e271]:
                  - link "Edit" [ref=f1e272] [cursor=pointer]:
                    - /url: "?edit=26#form"
                  - text: ·
                  - link "Lihat (membuka tab baru)" [ref=f1e273] [cursor=pointer]:
                    - /url: /dosen/26
                    - text: Lihat
                    - generic [ref=f1e274]: (membuka tab baru)
                  - text: ·
                  - button "Hapus" [ref=f1e275] [cursor=pointer]
            - row [ref=f1e276]:
              - cell "DB Dosen Batch 7" [ref=f1e277]:
                - generic [ref=f1e278]:
                  - generic [ref=f1e279]: DB
                  - strong [ref=f1e280]: Dosen Batch 7
              - cell "0177000007" [ref=f1e281]
              - cell "Lektor" [ref=f1e282]
              - cell "–" [ref=f1e283]
              - cell "–" [ref=f1e284]
              - cell "Belum" [ref=f1e285]
              - cell "Aktif" [ref=f1e286]
              - cell "17%" [ref=f1e288]
              - cell [ref=f1e289]:
                - generic [ref=f1e290]:
                  - link "Edit" [ref=f1e291] [cursor=pointer]:
                    - /url: "?edit=27#form"
                  - text: ·
                  - link "Lihat (membuka tab baru)" [ref=f1e292] [cursor=pointer]:
                    - /url: /dosen/27
                    - text: Lihat
                    - generic [ref=f1e293]: (membuka tab baru)
                  - text: ·
                  - button "Hapus" [ref=f1e294] [cursor=pointer]
            - row [ref=f1e295]:
              - cell "DB Dosen Batch 8" [ref=f1e296]:
                - generic [ref=f1e297]:
                  - generic [ref=f1e298]: DB
                  - strong [ref=f1e299]: Dosen Batch 8
              - cell "0177000008" [ref=f1e300]
              - cell "Lektor" [ref=f1e301]
              - cell "–" [ref=f1e302]
              - cell "–" [ref=f1e303]
              - cell "Belum" [ref=f1e304]
              - cell "Aktif" [ref=f1e305]
              - cell "17%" [ref=f1e307]
              - cell [ref=f1e308]:
                - generic [ref=f1e309]:
                  - link "Edit" [ref=f1e310] [cursor=pointer]:
                    - /url: "?edit=28#form"
                  - text: ·
                  - link "Lihat (membuka tab baru)" [ref=f1e311] [cursor=pointer]:
                    - /url: /dosen/28
                    - text: Lihat
                    - generic [ref=f1e312]: (membuka tab baru)
                  - text: ·
                  - button "Hapus" [ref=f1e313] [cursor=pointer]
            - row [ref=f1e314]:
              - cell "DI Dosen Impor Valid Dua, M.Kom." [ref=f1e315]:
                - generic [ref=f1e316]:
                  - generic [ref=f1e317]: DI
                  - strong [ref=f1e318]: Dosen Impor Valid Dua, M.Kom.
              - cell "0188000002" [ref=f1e319]
              - cell "Asisten Ahli" [ref=f1e320]
              - cell "–" [ref=f1e321]
              - cell "–" [ref=f1e322]
              - cell "Belum" [ref=f1e323]
              - cell "Aktif" [ref=f1e324]
              - cell "17%" [ref=f1e326]
              - cell [ref=f1e327]:
                - generic [ref=f1e328]:
                  - link "Edit" [ref=f1e329] [cursor=pointer]:
                    - /url: "?edit=20#form"
                  - text: ·
                  - link "Lihat (membuka tab baru)" [ref=f1e330] [cursor=pointer]:
                    - /url: /dosen/20
                    - text: Lihat
                    - generic [ref=f1e331]: (membuka tab baru)
                  - text: ·
                  - button "Hapus" [ref=f1e332] [cursor=pointer]
            - row [ref=f1e333]:
              - cell "DI Dr. Dosen Impor Valid Satu, M.T." [ref=f1e334]:
                - generic [ref=f1e335]:
                  - generic [ref=f1e336]: DI
                  - strong [ref=f1e337]: Dr. Dosen Impor Valid Satu, M.T.
              - cell "0188000001" [ref=f1e338]
              - cell "Lektor" [ref=f1e339]
              - cell "–" [ref=f1e340]
              - cell "–" [ref=f1e341]
              - cell "Belum" [ref=f1e342]
              - cell "Aktif" [ref=f1e343]
              - cell "17%" [ref=f1e345]
              - cell [ref=f1e346]:
                - generic [ref=f1e347]:
                  - link "Edit" [ref=f1e348] [cursor=pointer]:
                    - /url: "?edit=19#form"
                  - text: ·
                  - link "Lihat (membuka tab baru)" [ref=f1e349] [cursor=pointer]:
                    - /url: /dosen/19
                    - text: Lihat
                    - generic [ref=f1e350]: (membuka tab baru)
                  - text: ·
                  - button "Hapus" [ref=f1e351] [cursor=pointer]
            - row [ref=f1e352]:
              - cell "DO Dosen OIDC Uji, M.Kom." [ref=f1e353]:
                - generic [ref=f1e354]:
                  - generic [ref=f1e355]: DO
                  - strong [ref=f1e356]: Dosen OIDC Uji, M.Kom.
              - cell "0101000003" [ref=f1e357]
              - cell "–" [ref=f1e358]
              - cell "–" [ref=f1e359]
              - cell "Jaringan & Keamanan Siber" [ref=f1e360]
              - cell "Belum" [ref=f1e361]
              - cell "Aktif" [ref=f1e362]
              - cell "0%" [ref=f1e364]
              - cell [ref=f1e365]:
                - generic [ref=f1e366]:
                  - link "Edit" [ref=f1e367] [cursor=pointer]:
                    - /url: "?edit=18#form"
                  - text: ·
                  - link "Lihat (membuka tab baru)" [ref=f1e368] [cursor=pointer]:
                    - /url: /dosen/18
                    - text: Lihat
                    - generic [ref=f1e369]: (membuka tab baru)
                  - text: ·
                  - button "Hapus" [ref=f1e370] [cursor=pointer]
        - generic [ref=f1e371]:
          - generic [ref=f1e372]: Menampilkan 1–15 dari 24 dosen
          - navigation "Navigasi halaman" [ref=f1e373]:
            - button "Halaman sebelumnya" [disabled] [ref=f1e374]: ‹
            - button "1" [ref=f1e375] [cursor=pointer]
            - button "2" [ref=f1e376] [cursor=pointer]
            - button "Halaman berikutnya" [ref=f1e377] [cursor=pointer]: ›
```

# Test source

```ts
  1   | import { expect } from '@playwright/test';
  2   | import { loginAdmin, makeCsvUpload, resetMock, setMockMode, test } from './helpers.mjs';
  3   | 
  4   | test.describe('M03 Dosen (Admin)', () => {
  5   |     test.afterEach(async () => {
  6   |         await resetMock();
  7   |     });
  8   | 
  9   |     test('TC-M03-04 Email dosen sudah terdaftar ditolak', async ({ page }) => {
  10  |         await loginAdmin(page);
  11  |         await page.goto('/admin/dosen');
  12  |         await page.getByRole('link', { name: '+ Tambah Dosen' }).click();
  13  | 
  14  |         await page.getByLabel('Nama lengkap *').fill('Dosen Email Duplikat');
  15  |         await page.getByLabel('Email kampus *').fill('dosen01@uji.test');
  16  |         await page.getByLabel('NIDN / NIDK *').fill('0987654321');
  17  |         await page.getByRole('button', { name: 'Simpan Dosen' }).click();
  18  | 
  19  |         await expect(page.getByText(/Email dosen sudah digunakan|sudah terdaftar/i).first()).toBeVisible();
  20  |     });
  21  | 
  22  |     test('TC-M03-07 Impor CSV data dosen yang valid berhasil', async ({ page }) => {
  23  |         await loginAdmin(page);
  24  |         await page.goto('/admin/dosen');
  25  | 
  26  |         await page.getByRole('button', { name: 'Impor Excel / PDDikti' }).click();
  27  |         const csv = [
  28  |             'nidn;nama;email;status_kepegawaian;jabatan_fungsional;gelar_depan;gelar_belakang;bidang_keahlian',
  29  |             '0188000001;Dosen Impor Valid Satu;dosen.imp01@uji.test;tetap;Lektor;Dr.;M.T.;Sistem Terdistribusi',
  30  |             '0188000002;Dosen Impor Valid Dua;dosen.imp02@uji.test;tetap;Asisten Ahli;;M.Kom.;Jaringan Komputer',
  31  |         ].join('\n');
  32  |         await page.locator('#impor-dosen input[type="file"]').setInputFiles(makeCsvUpload('dosen-valid.csv', csv));
  33  |         await page.locator('#impor-dosen').getByRole('button', { name: 'Impor', exact: true }).click();
  34  | 
  35  |         await expect(page.locator('#impor-dosen')).toContainText('2 berhasil');
  36  |         await expect(page.locator('#impor-dosen')).toContainText('0 galat');
  37  |         await expect(page.locator('.panel-flush table.data')).toContainText('Dosen Impor Valid Satu');
  38  |     });
  39  | 
  40  |     test('TC-M03-08 Impor data dosen 10 baris dengan 2 NIDN ganda melaporkan sebagian gagal', async ({ page }) => {
  41  |         await loginAdmin(page);
  42  |         await page.goto('/admin/dosen');
  43  | 
  44  |         await page.getByRole('button', { name: 'Impor Excel / PDDikti' }).click();
  45  |         const rows = ['nidn;nama;email;status_kepegawaian;jabatan_fungsional'];
  46  |         for (let i = 1; i <= 8; i++) {
  47  |             rows.push(`017700000${i};Dosen Batch ${i};dosen.batch${i}@uji.test;tetap;Lektor`);
  48  |         }
  49  |         // 2 baris NIDN ganda (memakai NIDN dosen01 yang sudah ada: 0101000001, dan duplikat baris ke-1)
  50  |         rows.push('0101000001;Dosen Ganda DB;ganda.db@uji.test;tetap;Lektor');
  51  |         rows.push('0177000001;Dosen Ganda File;ganda.file@uji.test;tetap;Lektor');
  52  | 
  53  |         await page.locator('#impor-dosen input[type="file"]').setInputFiles(makeCsvUpload('dosen-partial.csv', rows.join('\n')));
  54  |         await page.locator('#impor-dosen').getByRole('button', { name: 'Impor', exact: true }).click();
  55  | 
  56  |         await expect(page.locator('#impor-dosen')).toContainText('8 berhasil');
  57  |         await expect(page.locator('#impor-dosen')).toContainText('2 galat');
  58  |         await expect(page.locator('#impor-dosen table')).toContainText('0101000001');
  59  |     });
  60  | 
  61  |     test('TC-M03-09 Impor file dosen dengan kolom tidak sesuai templat ditolak', async ({ page }) => {
  62  |         await loginAdmin(page);
  63  |         await page.goto('/admin/dosen');
  64  | 
  65  |         await page.getByRole('button', { name: 'Impor Excel / PDDikti' }).click();
  66  |         const csv = 'kolom_salah;judul_ngawur\nnilai1;nilai2\n';
  67  |         await page.locator('#impor-dosen input[type="file"]').setInputFiles(makeCsvUpload('dosen-salah.csv', csv));
  68  |         await page.locator('#impor-dosen').getByRole('button', { name: 'Impor', exact: true }).click();
  69  | 
  70  |         await expect(page.locator('#impor-dosen .alert-error')).toBeVisible();
  71  |     });
  72  | 
  73  |     test('TC-M03-10 Sinkronisasi SINTA dari form edit dosen berhasil menyimpan metrik', async ({ page }) => {
  74  |         await loginAdmin(page);
  75  |         await page.goto('/admin/dosen');
  76  | 
  77  |         const row = page.locator('.panel-flush table.data tbody tr', { hasText: 'Dosen Uji 01' }).first();
> 78  |         await row.getByRole('link', { name: 'Edit', exact: true }).click();
      |                                                                    ^ Error: locator.click: Test timeout of 60000ms exceeded.
  79  |         await expect(page.getByRole('button', { name: 'Sinkronkan SINTA' })).toBeVisible();
  80  | 
  81  |         await page.getByRole('button', { name: 'Sinkronkan SINTA' }).click();
  82  |         await expect(page.locator('.alert-ok')).toBeVisible();
  83  |     });
  84  | 
  85  |     test('TC-M03-13 Mencari dan memfilter tabel dosen berdasarkan nama, jafung, dan status', async ({ page }) => {
  86  |         await loginAdmin(page);
  87  |         await page.goto('/admin/dosen');
  88  | 
  89  |         await page.getByPlaceholder('Cari nama atau NIDN').fill('Dosen Uji');
  90  |         await page.getByLabel('Filter jabatan fungsional').selectOption('Lektor');
  91  |         await expect(page.locator('.panel-flush table.data tbody')).toContainText('Dosen Uji 01');
  92  |         await expect(page.locator('.panel-flush table.data tbody')).not.toContainText('Dosen Uji 02');
  93  | 
  94  |         await page.getByLabel('Filter jabatan fungsional').selectOption('');
  95  |         await page.getByLabel('Filter status').selectOption('aktif');
  96  |         await expect(page.locator('.panel-flush table.data tbody')).toContainText('Dosen Uji 02');
  97  |     });
  98  | 
  99  |     test('TC-M03-15 Sinkronisasi data dosen dari API CIS berhasil', async ({ page }) => {
  100 |         await resetMock();
  101 |         await loginAdmin(page);
  102 |         await page.goto('/admin/dosen');
  103 | 
  104 |         await page.getByRole('button', { name: 'Sinkronkan CIS' }).click();
  105 |         await expect(page.locator('.ntf-judul, .alert-ok').first()).toBeVisible();
  106 |         await expect(page.locator('.panel-flush table.data tbody')).toContainText('Dr. Budi Santoso CIS');
  107 |     });
  108 | 
  109 |     test('TC-M03-16 Sinkronisasi data dosen gagal saat API CIS tidak dapat diakses', async ({ page }) => {
  110 |         await setMockMode({ cis: '500' });
  111 |         await loginAdmin(page);
  112 |         await page.goto('/admin/dosen');
  113 | 
  114 |         await page.getByRole('button', { name: 'Sinkronkan CIS' }).click();
  115 |         await expect(page.locator('.alert-error').first()).toBeVisible();
  116 |         await expect(page.locator('.panel-flush table.data tbody')).toContainText('Dosen Uji 01');
  117 |     });
  118 | });
  119 | 
```