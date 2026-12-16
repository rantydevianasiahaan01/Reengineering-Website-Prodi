# Menjalankan 4 instance server aplikasi di port 8000-8003.
# Alasan: server bawaan PHP di Windows melayani satu permintaan sekaligus,
# sehingga pengujian beban terhadap satu instance hanya mengukur antrean,
# bukan kemampuan aplikasi. Empat instance memberi gambaran yang lebih wajar.
#
# Jalankan dari folder akar proyek:  .\test\Performance-Testing-k6\JALANKAN-SERVER.ps1
# Biarkan jendela-jendela yang terbuka tetap berjalan selama pengujian.

$akar = Split-Path -Parent (Split-Path -Parent (Split-Path -Parent $MyInvocation.MyCommand.Path))
Set-Location $akar

if (-not (Test-Path (Join-Path $akar 'artisan'))) {
    Write-Host "File artisan tidak ditemukan. Jalankan skrip ini dari folder proyek." -ForegroundColor Red
    exit 1
}

$ports = 8000, 8001, 8002, 8003
foreach ($p in $ports) {
    $bentrok = Get-NetTCPConnection -LocalPort $p -State Listen -ErrorAction SilentlyContinue
    if ($bentrok) { Write-Host "Port $p sudah terpakai, dilewati." -ForegroundColor Yellow; continue }
    Start-Process -FilePath 'php' -ArgumentList "artisan serve --port=$p" -WorkingDirectory $akar
    Write-Host "Server dijalankan di http://127.0.0.1:$p" -ForegroundColor Green
}

Write-Host ""
Write-Host "Menunggu server siap..." -ForegroundColor Cyan
Start-Sleep -Seconds 6

foreach ($p in $ports) {
    try {
        $r = Invoke-WebRequest -Uri "http://127.0.0.1:$p/" -UseBasicParsing -TimeoutSec 20
        Write-Host ("  port {0} -> HTTP {1}" -f $p, $r.StatusCode) -ForegroundColor Green
    } catch {
        Write-Host ("  port {0} -> GAGAL: {1}" -f $p, $_.Exception.Message) -ForegroundColor Red
    }
}
Write-Host ""
Write-Host "Kalau semua port menjawab HTTP 200, lanjutkan dengan JALANKAN-K6.ps1" -ForegroundColor Cyan
