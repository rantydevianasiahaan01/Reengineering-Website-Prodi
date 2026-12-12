<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Email konfirmasi pendaftaran peserta kegiatan prodi (UC-10 / TC-M14-01).
 */
class KonfirmasiPendaftaranKegiatanMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public string $namaPeserta,
        public string $kodePendaftaran,
        public string $judulKegiatan,
        public string $waktuKegiatan,
        public ?string $lokasiKegiatan = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Konfirmasi Pendaftaran: ' . $this->judulKegiatan,
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: $this->bangunHtml(),
        );
    }

    private function bangunHtml(): string
    {
        $nama = e($this->namaPeserta);
        $kode = e($this->kodePendaftaran);
        $judul = e($this->judulKegiatan);
        $waktu = e($this->waktuKegiatan);
        $lokasi = $this->lokasiKegiatan ? '<p>Lokasi / Tautan: <strong>' . e($this->lokasiKegiatan) . '</strong></p>' : '';

        return <<<HTML
<div style="font-family:sans-serif;line-height:1.6;color:#1f2937">
  <h2>Konfirmasi Pendaftaran Kegiatan</h2>
  <p>Halo <strong>{$nama}</strong>,</p>
  <p>Pendaftaran Anda pada kegiatan <strong>{$judul}</strong> telah berhasil dicatat.</p>
  <p>Kode Pendaftaran Anda: <strong style="font-size:18px;letter-spacing:1px">{$kode}</strong></p>
  <p>Waktu Pelaksanaan: <strong>{$waktu}</strong></p>
  {$lokasi}
  <p>Simpan kode pendaftaran ini untuk verifikasi kehadiran dan pengunduhan e-sertifikat.</p>
</div>
HTML;
    }
}
