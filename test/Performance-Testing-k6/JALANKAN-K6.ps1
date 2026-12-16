# Menjalankan keempat skenario Performance Testing dan menyimpan hasil aslinya.
# Prasyarat: k6 terpasang, dan JALANKAN-SERVER.ps1 sudah dijalankan.
# Jalankan dari folder akar proyek:  .\test\Performance-Testing-k6\JALANKAN-K6.ps1

$ErrorActionPreference = 'Continue'
$folder = Split-Path -Parent $MyInvocation.MyCommand.Path
Set-Location $folder

if (-not (Get-Command k6 -ErrorAction SilentlyContinue)) {
    Write-Host "k6 belum terpasang." -ForegroundColor Red
    Write-Host "Pasang dengan salah satu perintah berikut, lalu buka PowerShell baru:"
    Write-Host "  winget install k6 --source winget"
    Write-Host "  choco install k6"
    exit 1
}

New-Item -ItemType Directory -Force -Path 'hasil' | Out-Null
$env:PORTS = '8000,8001,8002,8003'
$env:HOST  = 'http://127.0.0.1'

$skenario = @(
    @{ berkas = 'skrip/01-smoke.js';  nama = 'Smoke Testing';  menit = '< 1' },
    @{ berkas = 'skrip/02-load.js';   nama = 'Load Testing';   menit = '5'   },
    @{ berkas = 'skrip/03-stress.js'; nama = 'Stress Testing'; menit = '6'   },
    @{ berkas = 'skrip/04-spike.js';  nama = 'Spike Testing';  menit = '3.5' }
)

$mulai = Get-Date
foreach ($s in $skenario) {
    Write-Host ""
    Write-Host ("=" * 62) -ForegroundColor Cyan
    Write-Host ("MENJALANKAN: {0}  (perkiraan {1} menit)" -f $s.nama, $s.menit) -ForegroundColor Cyan
    Write-Host ("=" * 62) -ForegroundColor Cyan
    $log = 'hasil/' + [IO.Path]::GetFileNameWithoutExtension($s.berkas) + '-konsol.txt'
    k6 run $s.berkas 2>&1 | Tee-Object -FilePath $log
}

Write-Host ""
Write-Host ("Selesai dalam {0:n1} menit." -f ((Get-Date) - $mulai).TotalMinutes) -ForegroundColor Green
Write-Host "Berkas hasil ada di folder: $folder\hasil" -ForegroundColor Green
Get-ChildItem 'hasil' | Select-Object Name, @{n='KB';e={[math]::Round($_.Length/1KB,1)}} | Format-Table
Write-Host "Kirimkan seluruh isi folder hasil ke Claude untuk disusun jadi laporan." -ForegroundColor Cyan
